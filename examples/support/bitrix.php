<?php

declare(strict_types=1);

# Заглушки API Битрикс для запуска примера без установленного Битрикса. В проекте эти классы даёт ядро.
# IncludeComponent повторяет порядок ядра: result_modifier.php, затем template.php, затем в результате остаются
# только ключи из setResultCacheKeys(). Поэтому шаблон видит то же состояние, что и в Битриксе.

/** @var array<string, array<string, mixed>> $componentData исходные данные компонентов по имени компонента */
$componentData = [];

final class CBitrixComponent
{
    /** @var list<string>|false */
    public array|false $keys = false;

    /** @param list<string> $arResultCacheKeys */
    public function setResultCacheKeys(array $arResultCacheKeys): void
    {
        $this->keys = $this->keys === false ? $arResultCacheKeys : array_merge($this->keys, $arResultCacheKeys);
    }
}

final readonly class CBitrixComponentTemplate
{
    public function __construct(private CBitrixComponent $component)
    {
    }

    public function getComponent(): CBitrixComponent
    {
        return $this->component;
    }
}

final class CMain
{
    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function IncludeComponent(string $componentName, string $componentTemplate, array $arParams, bool $returnResult = false): array
    {
        global $componentData;

        $arResult = $componentData[$componentName] ?? [];
        $component = new CBitrixComponent();
        $template = new CBitrixComponentTemplate(component: $component);
        $modifier = Closure::bind(
            function () use (&$arResult, $arParams): void {
                require __DIR__ . '/../local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php';
            },
            $template,
        );
        $render = Closure::bind(
            function () use (&$arResult, $arParams): void {
                require __DIR__ . '/../local/templates/shop/components/bitrix/catalog.section/grid/template.php';
            },
            $template,
        );
        $modifier();
        $render();

        if ($component->keys === false) {
            return $returnResult ? $arResult : [];
        }

        $cached = [];
        foreach ($component->keys as $key) {
            if (array_key_exists(key: $key, array: $arResult)) {
                $cached[$key] = $arResult[$key];
            }
        }

        return $cached;
    }
}
