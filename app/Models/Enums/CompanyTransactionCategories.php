<?php

namespace App\Models\Enums;

/**
 * Groups the company's transaction types (account_ledgers) for the HQ
 * finances, and names each type for a person.
 */
class CompanyTransactionCategories
{
    public const INCOME = 'income';
    public const FUEL = 'fuel';
    public const PILOT_PAY = 'pay';
    public const MAINTENANCE = 'maintenance';
    public const FEES = 'fees';
    public const HUBS = 'hubs';
    public const AIRCRAFT = 'aircraft';
    public const OTHER = 'other';

    /** Category per transaction type. */
    public const OF_TYPE = [
        AirlineTransactionTypes::ContractIncome => self::INCOME,
        AirlineTransactionTypes::GeneralIncome => self::INCOME,
        AirlineTransactionTypes::FuelFees => self::FUEL,
        AirlineTransactionTypes::ContractExpenditure => self::PILOT_PAY,
        AirlineTransactionTypes::AircraftMaintenanceFee => self::MAINTENANCE,
        AirlineTransactionTypes::LandingFees => self::FEES,
        AirlineTransactionTypes::GroundHandlingFees => self::FEES,
        AirlineTransactionTypes::HubRentalFees => self::HUBS,
        AirlineTransactionTypes::AircraftStorageFees => self::AIRCRAFT,
        AirlineTransactionTypes::AircraftRentalFee => self::AIRCRAFT,
        AirlineTransactionTypes::GeneralExpenditure => self::OTHER,
    ];

    public const LABELS = [
        AirlineTransactionTypes::ContractIncome => 'Contract income',
        AirlineTransactionTypes::GeneralIncome => 'Other income',
        AirlineTransactionTypes::FuelFees => 'Fuel',
        AirlineTransactionTypes::ContractExpenditure => 'Pilot pay',
        AirlineTransactionTypes::AircraftMaintenanceFee => 'Maintenance',
        AirlineTransactionTypes::LandingFees => 'Landing fee',
        AirlineTransactionTypes::GroundHandlingFees => 'Ground handling',
        AirlineTransactionTypes::HubRentalFees => 'Hub rent',
        AirlineTransactionTypes::AircraftStorageFees => 'Aircraft parking',
        AirlineTransactionTypes::AircraftRentalFee => 'Aircraft ownership',
        AirlineTransactionTypes::GeneralExpenditure => 'Other costs',
    ];

    public static function of(int $type): string
    {
        return self::OF_TYPE[$type] ?? self::OTHER;
    }

    public static function label(int $type): string
    {
        return self::LABELS[$type] ?? 'Other';
    }
}
