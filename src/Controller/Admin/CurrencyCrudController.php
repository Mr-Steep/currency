<?php

namespace App\Controller\Admin;

use App\Entity\Currency;
use App\Service\CurrencyRateSynchronizer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

final class CurrencyCrudController extends AbstractCrudController
{
    public function __construct(
        #[Autowire('%app.currency.base%')] private readonly string $baseCurrency,
        #[Autowire('%app.currency.default_codes%')] private readonly array $defaultCodes,
        #[Autowire('%app.currency.allowed_codes%')] private readonly array $allowedCodes,
        private readonly CurrencyRateSynchronizer $synchronizer,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Currency::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $guidance = $this->buildGuidanceMessage();

        return $crud
            ->setEntityLabelInSingular('Currency')
            ->setEntityLabelInPlural('Currencies')
            ->setDefaultSort(['code' => 'ASC'])
            ->setHelp(Crud::PAGE_INDEX, $guidance)
            ->setHelp(Crud::PAGE_NEW, $guidance)
            ->setHelp(Crud::PAGE_EDIT, $guidance);
    }

    public function configureActions(Actions $actions): Actions
    {
        $filterBaseCurrency = function (Action $action): Action {
            return $action->displayIf(function (Currency $currency): bool {
                return strtoupper($currency->getCode()) !== $this->getBaseCode();
            });
        };

        return $actions
            ->update(Crud::PAGE_INDEX, Action::DELETE, $filterBaseCurrency)
            ->update(Crud::PAGE_DETAIL, Action::DELETE, $filterBaseCurrency);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield TextField::new('code')
            ->setLabel('Code')
            ->setHelp('3-letter ISO code (e.g. USD).')
            ->setFormTypeOption('attr', [
                'maxlength' => 3,
                'style' => 'text-transform:uppercase',
            ]);
        yield TextField::new('name')
            ->setLabel('Name')
            ->setHelp('Optional friendly title.');
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entity): void
    {
        if ($entity instanceof Currency && strtoupper($entity->getCode()) === $this->getBaseCode()) {
            $this->addFlash('danger', sprintf('Cannot delete the base currency (%s).', $this->getBaseCode()));

            return;
        }

        try {
            parent::deleteEntity($entityManager, $entity);
        } finally {
            if ($entity instanceof Currency) {
                $this->refreshRates();
            }
        }
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entity): void
    {
        $shouldRefresh = false;
        $originalCode = null;

        if ($entity instanceof Currency) {
            $baseCode = $this->getBaseCode();
            $newCode = strtoupper($entity->getCode());

            $originalData = $entityManager->getUnitOfWork()->getOriginalEntityData($entity);
            $originalCode = strtoupper($originalData['code'] ?? $newCode);

            if ($originalCode === $baseCode && $newCode !== $baseCode) {
                $this->addFlash('danger', sprintf('Cannot change the base currency code (%s).', $baseCode));
                $newCode = $baseCode;
            }

            if ($originalCode !== $baseCode && $newCode === $baseCode) {
                $this->addFlash('danger', sprintf('Code "%s" is reserved as the base currency.', $baseCode));
                $entity->setCode($originalCode);

                return;
            }

            if (!$this->isSupportedCode($newCode)) {
                $this->addFlash('danger', sprintf('Недопустимый код валюты "%s". Доступные коды: %s.', $newCode, $this->formatSupportedCodes()));
                $entity->setCode($originalCode);

                return;
            }

            $entity->setCode($newCode);

            if ($originalCode !== $newCode) {
                $shouldRefresh = true;
            }
        }

        parent::updateEntity($entityManager, $entity);

        if ($entity instanceof Currency && $shouldRefresh) {
            if (!$this->refreshRates()) {
                $entity->setCode($originalCode);
                $entityManager->flush();
                $this->addFlash('warning', sprintf('Restored code "%s" because the service cannot fetch rates for the new value.', $originalCode));
            }
        }
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entity): void
    {
        if ($entity instanceof Currency) {
            $baseCode = $this->getBaseCode();
            $normalizedCode = strtoupper($entity->getCode());

            if ($normalizedCode === $baseCode) {
                $this->addFlash('danger', sprintf('Currency "%s" already exists as the base currency.', $baseCode));

                return;
            }

            if (!$this->isSupportedCode($normalizedCode)) {
                $this->addFlash('danger', sprintf('Недопустимый код валюты "%s". Доступные коды: %s.', $normalizedCode, $this->formatSupportedCodes()));

                return;
            }

            $entity->setCode($normalizedCode);
        }

        parent::persistEntity($entityManager, $entity);

        if ($entity instanceof Currency) {
            if (!$this->refreshRates()) {
                $entityManager->remove($entity);
                $entityManager->flush();
                $this->addFlash('warning', sprintf('Currency "%s" was removed because the service cannot provide its exchange rate.', $entity->getCode()));
            }
        }
    }

    private function refreshRates(): bool
    {
        try {
            $this->synchronizer->sync();
            return true;
        } catch (Throwable $exception) {
            $this->addFlash('danger', 'Failed to refresh currency rates: ' . $exception->getMessage());
            return false;
        }
    }

    private function getBaseCode(): string
    {
        return strtoupper($this->baseCurrency);
    }

    /**
     * @return string[]
     */
    private function getDefaultCodes(): array
    {
        return array_map('strtoupper', $this->defaultCodes);
    }

    /**
     * @return string[]
     */
    private function getSupportedCodes(): array
    {
        return array_values(array_unique(array_merge(
            $this->getDefaultCodes(),
            array_map('strtoupper', $this->allowedCodes)
        )));
    }

    private function isSupportedCode(string $code): bool
    {
        return in_array(strtoupper($code), $this->getSupportedCodes(), true);
    }

    private function buildGuidanceMessage(): string
    {
        $defaults = implode(', ', $this->getDefaultCodes());
        $additional = array_diff($this->getSupportedCodes(), $this->getDefaultCodes());

        $message = sprintf('Предустановлены валюты: %s.', $defaults);
        if ($additional) {
            $message .= sprintf(' Можно добавить: %s.', implode(', ', $additional));
        }

        return $message . ' Используйте трёхбуквенные ISO-коды, поддерживаемые FreeCurrencyAPI.';
    }

    private function formatSupportedCodes(): string
    {
        return implode(', ', $this->getSupportedCodes());
    }
}
