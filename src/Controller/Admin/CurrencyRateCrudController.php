<?php

namespace App\Controller\Admin;

use App\Entity\CurrencyRate;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class CurrencyRateCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return CurrencyRate::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Currency Rate')
            ->setEntityLabelInPlural('Currency Rates')
            ->setDefaultSort(['currency' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->onlyOnIndex();
        yield TextField::new('baseCurrency')->setLabel('Base');
        yield TextField::new('currency')->setLabel('Currency');
        yield NumberField::new('rate')
            ->setLabel('Rate')
            ->setNumDecimals(6)
            ->formatValue(static fn ($value) => number_format((float) $value, 6));
        yield DateTimeField::new('fetchedAt')->setLabel('Last updated')->setFormat('yyyy-MM-dd HH:mm');
    }
}
