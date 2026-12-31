<?php

declare(strict_types=1);

# Заглушки API Битрикс для запуска примера без установленного Битрикса. В проекте эти классы даёт ядро.

/** @var array<string, array<string, mixed>> $componentResults результаты IncludeComponent по имени компонента */
$componentResults = [];

final class CBitrixComponent
{
    /** @var list<string> */
    public array $keys = [];

    /** @param list<string> $arResultCacheKeys */
    public function setResultCacheKeys(array $arResultCacheKeys): void
    {
        $this->keys = $arResultCacheKeys;
    }
}

final class CBitrixComponentTemplate
{
    public function getComponent(): CBitrixComponent
    {
        return new CBitrixComponent();
    }
}

final class CMain
{
    /**
     * Компонент отдаёт NAV_STATE, который в проекте готовит result_modifier.php его шаблона.
     *
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function IncludeComponent(string $componentName, string $componentTemplate, array $arParams, bool $returnResult = false): array
    {
        global $componentResults;

        return $componentResults[$componentName] ?? [];
    }
}
