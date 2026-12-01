<?php

namespace Crm\UsersModule\DataProviders;

use Crm\ApplicationModule\Models\User\UserDataProviderInterface;
use Crm\UsersModule\Repositories\AddressChangeRequestsRepository;
use Crm\UsersModule\Repositories\AddressesMetaRepository;

class AddressChangeRequestsUserDataProvider implements UserDataProviderInterface
{
    public function __construct(
        private readonly AddressChangeRequestsRepository $addressChangeRequestsRepository,
        private readonly AddressesMetaRepository $addressesMetaRepository,
    ) {
    }

    public static function identifier(): string
    {
        return 'address_change_requests';
    }

    public function data($userId): ?array
    {
        return null;
    }

    public function download($userId)
    {
        return [];
    }

    public function downloadAttachments($userId)
    {
        return [];
    }

    public function protect($userId): array
    {
        return [];
    }

    public function delete($userId, $protectedData = [])
    {
        $addressChangeRequests = $this->addressChangeRequestsRepository->userRequests($userId)->fetchAll();
        $oldAddressGdprRemovalTemplate = self::oldAddressGdprRemovalTemplate();

        foreach ($addressChangeRequests as $addressChangeRequest) {
            if (in_array($addressChangeRequest->id, $protectedData, true)) {
                // protected address change requests are not removed (eg. protected by orders for accounting)
                // (but `old_*` columns (previous version of address) is anonymized)
                $this->addressChangeRequestsRepository->update($addressChangeRequest, $oldAddressGdprRemovalTemplate);
            } else {
                $this->addressesMetaRepository->deleteByAddressChangeRequestId($addressChangeRequest->id);
                $this->addressChangeRequestsRepository->delete($addressChangeRequest);
            }
            // remove audit logs also for protected rows; we don't need them
            $this->addressChangeRequestsRepository->markAuditLogsForDelete($addressChangeRequest->getSignature());
        }
    }

    public function canBeDeleted($userId): array
    {
        return [true, null];
    }

    private static function oldAddressGdprRemovalTemplate(): array
    {
        return [
            'old_first_name' => 'GDPR removal',
            'old_last_name' => 'GDPR removal',
            'old_company_name' => 'GDPR removal',
            'old_street' => 'GDPR removal',
            'old_number' => 'GDPR removal',
            'old_city' => 'GDPR removal',
            'old_zip' => 'GDPR removal',
            'old_country_id' => null,
            'old_company_id' => 'GDPR removal',
            'old_company_tax_id' => 'GDPR removal',
            'old_company_vat_id' => 'GDPR removal',
            'old_phone_number' => 'GDPR removal',
        ];
    }
}
