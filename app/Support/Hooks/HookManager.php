<?php

declare(strict_types=1);

namespace App\Support\Hooks;

use Closure;
use Illuminate\Container\Attributes\Singleton;
use ReflectionFunction;
use ReflectionMethod;

/**
 * Modüllerin çekirdeğe katkı verdiği genişleme noktası tetikleyicisi.
 *
 * İki tür hook vardır:
 *  - action: bir noktada yan etki çalıştırır (`do`), dönüş değeri yoktur.
 *  - filter: bir değeri zincirleme dönüştürür (`apply`), dönüş değeri vardır.
 *
 * Hook argümanları callback'in parametrelerine **sırayla** eşlenir (filter'da
 * ilk parametre dönüştürülen değerdir); fazladan parametreler container ile
 * çözülür, bu yüzden bağımlılıklar type-hint ile alınabilir. Sınıf tipli bir
 * argüman (ör. `ServiceRecord $record`) container'dan yeniden üretilmez,
 * gönderilen nesne gelir. Öncelik (priority) küçükten büyüğe çalışır.
 */
#[Singleton]
final class HookManager
{
    /**
     * @var array<string, array<int, array<int, callable>>>
     */
    private array $actions = [];

    /**
     * @var array<string, array<int, array<int, callable>>>
     */
    private array $filters = [];

    public function action(string $hook, callable $callback, int $priority = 10): void
    {
        $this->actions[$hook][$priority][] = $callback;
    }

    public function filter(string $hook, callable $callback, int $priority = 10): void
    {
        $this->filters[$hook][$priority][] = $callback;
    }

    public function do(string $hook, mixed ...$args): void
    {
        foreach ($this->sorted($this->actions[$hook] ?? []) as $callback) {
            app()->call($callback, $this->named($callback, $args));
        }
    }

    public function apply(string $hook, mixed $value, mixed ...$args): mixed
    {
        foreach ($this->sorted($this->filters[$hook] ?? []) as $callback) {
            $value = app()->call($callback, $this->named($callback, [$value, ...$args]));
        }

        return $value;
    }

    public function hasActions(string $hook): bool
    {
        return ($this->actions[$hook] ?? []) !== [];
    }

    /**
     * Sıralı argümanları callback'in parametre adlarına bağlar; kalan
     * parametreler container'a bırakılır.
     *
     * @param  array<int|string, mixed>  $args
     * @return array<string, mixed>
     */
    private function named(callable $callback, array $args): array
    {
        $reflection = is_array($callback)
            ? new ReflectionMethod($callback[0], $callback[1])
            : new ReflectionFunction(Closure::fromCallable($callback));

        $named = [];
        $positional = array_values($args);

        foreach ($reflection->getParameters() as $index => $parameter) {
            if ($parameter->isVariadic() || ! array_key_exists($index, $positional)) {
                break;
            }

            $named[$parameter->getName()] = $positional[$index];
        }

        return $named;
    }

    /**
     * @param  array<int, array<int, callable>>  $byPriority
     * @return array<int, callable>
     */
    private function sorted(array $byPriority): array
    {
        if ($byPriority === []) {
            return [];
        }

        ksort($byPriority);

        return array_merge(...array_values($byPriority));
    }
}
