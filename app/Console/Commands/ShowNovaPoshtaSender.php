<?php

namespace App\Console\Commands;

use App\Support\NovaPoshta\NovaPoshtaClient;
use App\Support\NovaPoshta\NovaPoshtaException;
use Illuminate\Console\Command;

class ShowNovaPoshtaSender extends Command
{
    /**
     * @var string
     */
    protected $signature = 'np:sender';

    /**
     * @var string
     */
    protected $description = 'List the Nova Poshta senders and contact persons of the API key, for the NOVA_POSHTA_SENDER_* settings';

    public function handle(NovaPoshtaClient $client): int
    {
        try {
            $senders = $client->call('Counterparty', 'getCounterparties', ['CounterpartyProperty' => 'Sender', 'Page' => '1']);

            foreach ($senders as $sender) {
                $this->components->twoColumnDetail('<fg=green>Sender</>', (string) ($sender['Description'] ?? ''));
                $this->components->twoColumnDetail('NOVA_POSHTA_SENDER_REF', (string) ($sender['Ref'] ?? ''));

                $contacts = $client->call('Counterparty', 'getCounterpartyContactPersons', ['Ref' => $sender['Ref'] ?? '', 'Page' => '1']);

                foreach ($contacts as $contact) {
                    $this->components->twoColumnDetail(
                        'NOVA_POSHTA_SENDER_CONTACT_REF',
                        ($contact['Ref'] ?? '').' <fg=gray>'.($contact['Description'] ?? '').', '.($contact['Phones'] ?? '').'</>',
                    );
                }

                $this->newLine();
            }
        } catch (NovaPoshtaException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('NOVA_POSHTA_SENDER_CITY_REF and NOVA_POSHTA_SENDER_WAREHOUSE_REF are the refs of the branch you hand parcels over at: find it in the np_warehouses table (after np:sync-directory).');

        return self::SUCCESS;
    }
}
