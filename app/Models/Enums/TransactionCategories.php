<?php

namespace App\Models\Enums;

/**
 * Groups the pilot's transaction types for the finances page, and names each
 * type for a person.
 */
class TransactionCategories
{
    public const CONTRACT = 'contract';
    public const BONUS = 'bonus';
    public const FUEL = 'fuel';
    public const RENTAL = 'rental';
    public const MAINTENANCE = 'maintenance';
    public const AIRCRAFT = 'aircraft';
    public const LOAN = 'loan';
    public const FEES = 'fees';

    /** Category per transaction type. */
    public const OF_TYPE = [
        TransactionTypes::FlightPay => self::CONTRACT,
        TransactionTypes::ContractPenalty => self::CONTRACT,
        TransactionTypes::Bonus => self::BONUS,
        TransactionTypes::FlightFeesFuel => self::FUEL,
        TransactionTypes::FuelPenalty => self::FUEL,
        TransactionTypes::Rental => self::RENTAL,
        TransactionTypes::AircraftMaintenanceFee => self::MAINTENANCE,
        TransactionTypes::MonthlyOwnership => self::AIRCRAFT,
        TransactionTypes::AircraftPurchase => self::AIRCRAFT,
        TransactionTypes::AircraftSale => self::AIRCRAFT,
        TransactionTypes::Loan => self::LOAN,
        TransactionTypes::LoanInterest => self::LOAN,
        TransactionTypes::FlightFeesGround => self::FEES,
        TransactionTypes::FlightFeesLanding => self::FEES,
        TransactionTypes::Jumpseat => self::FEES,
    ];

    public const LABELS = [
        TransactionTypes::FlightPay => 'Contract pay',
        TransactionTypes::Jumpseat => 'Jumpseat',
        TransactionTypes::ContractPenalty => 'Contract cancellation',
        TransactionTypes::FuelPenalty => 'Refuelling penalty',
        TransactionTypes::Bonus => 'Bonus',
        TransactionTypes::Rental => 'Rental charge',
        TransactionTypes::FlightFeesFuel => 'Fuel',
        TransactionTypes::FlightFeesGround => 'Ground handling',
        TransactionTypes::FlightFeesLanding => 'Landing fee',
        TransactionTypes::AircraftMaintenanceFee => 'Maintenance',
        TransactionTypes::MonthlyOwnership => 'Monthly ownership',
        TransactionTypes::AircraftPurchase => 'Aircraft purchase',
        TransactionTypes::AircraftSale => 'Aircraft sale',
        TransactionTypes::LoanInterest => 'Loan interest',
    ];

    public static function of(int $type): string
    {
        return self::OF_TYPE[$type] ?? self::FEES;
    }

    public static function label(int $type, float $amount): string
    {
        if ($type === TransactionTypes::Loan) {
            return $amount >= 0 ? 'Loan drawn' : 'Loan repayment';
        }

        return self::LABELS[$type] ?? 'Other';
    }

    /** @return list<int> */
    public static function typesIn(string $category): array
    {
        return array_keys(array_filter(self::OF_TYPE, fn (string $c) => $c === $category));
    }
}
