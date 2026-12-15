<?php

declare(strict_types=1);

use KaririCode\Console\Contract\{Command, Input, InputDefinition, Output};
use KaririCode\Console\Enum\{ExitCode, ExitCodePolicy};
use KaririCode\Console\Input\ArgvInput;
use KaririCode\Console\Output\ConsoleOutput;
use KaririCode\Console\Provider\ConsoleServiceProvider;
use KaririCode\Console\ValueObject\ArgumentDescriptor;

require __DIR__ . '/Checkout.php';
loadChannel('transports');

final class Buy implements Command
{
    public string $name { get => 'buy'; }
    public string $description { get => 'Submit a JSON purchase'; }

    public function __construct(private readonly Checkout $checkout) {}

    public function configure(InputDefinition $definition): void
    {
        $definition->addArgument(new ArgumentDescriptor('order', 'JSON order'));
    }

    public function execute(Input $input, Output $output): ExitCode
    {
        $reply = $this->checkout->invoke('Bearer ' . getenv('FL13_TOKEN'), $input->getArgument('order'));
        $output->writeln($reply->json());
        return match ($reply->status) {
            'paid','replayed'=>ExitCode::Success,
            'denied'=>ExitCode::NoPermission,
            'unavailable'=>ExitCode::TempFail,
            default=>ExitCode::DataError,
        };
    }
}

exit(ConsoleServiceProvider::buildApplication('Orders', '1.0', exitCodes: ExitCodePolicy::Sysexits)
    ->add(new Buy($checkout))->dispatch(new ArgvInput(), new ConsoleOutput()));
