<?php

namespace App\Enums;

enum BotSessionState: string
{
    case Discovery = 'discovery';
    case CatalogSearch = 'catalog_search';
    case NoMatch = 'no_match';
    case Purchase = 'purchase';
    case Leasing = 'leasing';
    case Delivery = 'delivery';
    case Warranty = 'warranty';
    case Company = 'company';
    case ContactCollection = 'contact_collection';
    case Escalated = 'escalated';
    case HandedOff = 'handed_off';
    case Completed = 'completed';

    /**
     * Проверяет допустимость перехода состояния диалога.
     *
     * @param  self  $state  Целевое состояние для перехода.
     */
    public function canTransitionTo(self $state): bool
    {
        if ($this === $state || $state === self::Escalated) {
            return true;
        }

        return match ($this) {
            self::Discovery => in_array($state, [
                self::CatalogSearch,
                self::Purchase,
                self::Leasing,
                self::Delivery,
                self::Warranty,
                self::Company,
                self::ContactCollection,
            ], true),
            self::CatalogSearch => in_array($state, [
                self::NoMatch,
                self::Purchase,
                self::ContactCollection,
            ], true),
            self::NoMatch => in_array($state, [
                self::CatalogSearch,
                self::ContactCollection,
            ], true),
            self::Purchase, self::Leasing, self::Delivery, self::Warranty, self::Company => $state === self::ContactCollection,
            self::ContactCollection => in_array($state, [
                self::HandedOff,
                self::Completed,
            ], true),
            self::Escalated => $state === self::HandedOff,
            self::HandedOff, self::Completed => false,
        };
    }
}
