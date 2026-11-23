<?php
declare(strict_types=1);

namespace Crm\UsersModule\ViewObjects;

use Crm\ApplicationModule\Helpers\Arrayable;
use Crm\ApplicationModule\Helpers\ArrayableTrait;
use Nette\Database\Table\ActiveRow;

class Address implements Arrayable
{
    use ArrayableTrait;

    /**
     * We encourage the use of named arguments to avoid future breaking changes in extensibility.
     */
    public function __construct(
        public readonly ?int $id,
        public readonly ?string $type,
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $street,
        public readonly ?string $number,
        public readonly ?string $city,
        public readonly ?string $zip,
        public readonly ?Country $country,
        public readonly ?string $phoneNumber,
        public readonly ?string $companyName,
        public readonly ?string $companyId,
        public readonly ?string $companyTaxId,
        public readonly ?string $companyVatId,
        public readonly bool $isDefault = false,
    ) {
    }

    /**
     * Accepts row from `addresses` or `address_change_requests` (version of the address). Both share address columns.
     */
    public static function fromActiveRow(ActiveRow $address): self
    {
        $country = $address->country
            ? Country::fromActiveRow($address->country)
            : null;

        $isChangeRequest = $address->getTable()->getName() === 'address_change_requests';

        return new self(
            id: $isChangeRequest ? $address->address_id : $address->id,
            type: $address->type,
            firstName: $address->first_name,
            lastName: $address->last_name,
            street: $address->street,
            number: $address->number,
            city: $address->city,
            zip: $address->zip,
            country: $country,
            phoneNumber: $address->phone_number,
            companyName: $address->company_name,
            companyId: $address->company_id,
            companyTaxId: $address->company_tax_id,
            companyVatId: $address->company_vat_id,
            isDefault: !$isChangeRequest && $address->is_default,
        );
    }

    public function formatSimpleWithType(): string
    {
        return "[{$this->type}] " . $this->formatSimple();
    }

    public function formatSimple(): string
    {
        $entries = [
            "{$this->firstName} {$this->lastName}",
            "{$this->street} {$this->number}",
            "{$this->zip} {$this->city}",
        ];

        if ($this->country) {
            $entries[] = $this->country->isoCode;
        }
        return implode(", ", $entries);
    }
}
