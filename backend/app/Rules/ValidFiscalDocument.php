<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidFiscalDocument implements ValidationRule
{
    public function __construct(private readonly ?string $documentType)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $documentType = strtoupper((string) $this->documentType);
        $number = preg_replace('/\D+/', '', (string) $value);

        if ($documentType === 'CPF' && ! $this->isValidCpf($number)) {
            $fail('O CPF informado e invalido.');
            return;
        }

        if ($documentType === 'CNPJ' && ! $this->isValidCnpj($number)) {
            $fail('O CNPJ informado e invalido.');
            return;
        }

        if (! in_array($documentType, ['CPF', 'CNPJ'], true)) {
            $fail('O tipo de documento informado e invalido.');
        }
    }

    private function isValidCpf(string $number): bool
    {
        if (strlen($number) !== 11 || preg_match('/^(\d)\1{10}$/', $number)) {
            return false;
        }

        for ($position = 9; $position <= 10; $position++) {
            $sum = 0;
            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $number[$i] * (($position + 1) - $i);
            }

            $digit = ($sum * 10) % 11;
            $digit = $digit === 10 ? 0 : $digit;

            if ($digit !== (int) $number[$position]) {
                return false;
            }
        }

        return true;
    }

    private function isValidCnpj(string $number): bool
    {
        if (strlen($number) !== 14 || preg_match('/^(\d)\1{13}$/', $number)) {
            return false;
        }

        $weights = [
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        ];

        foreach ($weights as $round => $items) {
            $sum = 0;
            foreach ($items as $index => $weight) {
                $sum += (int) $number[$index] * $weight;
            }

            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;

            if ($digit !== (int) $number[12 + $round]) {
                return false;
            }
        }

        return true;
    }
}
