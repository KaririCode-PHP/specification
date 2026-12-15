<?php

declare(strict_types=1);

namespace Channels;

use Checkout\Plan;

final readonly class EstimateEndpoint
{
    public function __construct(private Plan $plan) {}

    private function answer(mixed $line): array
    {
        $result = $this->plan->flow->run($line, ['revision'=>$this->plan->revision]);
        if ($result->isRejected()) {
            return ['errors'=>array_column($result->errors, 'field')];
        }
        $quote = $result->run->state->data;
        return ['revision'=>$this->plan->revision, 'net'=>$quote->netCents, 'tax'=>$quote->taxCents];
    }

    public function http(string $body): array
    {
        try {
            $line = json_decode($body, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [400, '{"errors":["json"]}'];
        }
        $answer = $this->answer($line);
        return [isset($answer['errors']) ? 422 : 200, json_encode($answer, JSON_THROW_ON_ERROR)];
    }

    public function cli(array $args): array
    {
        $line = null;
        if (array_is_list($args) && count($args) === 3) {
            $line = array_combine(['quantity', 'months', 'zone'], array_map(
                static fn(mixed $s) => is_string($s) && (string)(int)$s === $s ? (int)$s : null,
                $args,
            ));
        }
        $answer = $this->answer($line);
        return [isset($answer['errors']) ? 2 : 0, json_encode($answer, JSON_THROW_ON_ERROR) . "\n"];
    }
}
