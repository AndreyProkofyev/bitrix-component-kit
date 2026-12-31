# История изменений

## 0.1.2 — не выпущено

- Пример Vue и JSON API приведён к жизненному циклу компонента Битрикса. `result_modifier.php` сохраняет `NAV_STATE` и публичную проекцию `PRODUCTS`, шаблон списка выводит только карточки, а страница печатает начальные данные Vue после компонентов. `api/catalog/index.php` запускает компонент, отбрасывает HTML шаблона и возвращает `products` и `pagination` со ссылками на JSON API. Заглушки `examples/run.php` выполняют шаблон внутри `IncludeComponent()` и оставляют только ключи из `setResultCacheKeys()`.

## 0.1.1 — 2026-12-31

- В README уточнено описание `PageLinks`: публичные поля объекта — `pages`, `prevUrl` и `nextUrl`, а массив из `PageLinks::toArray()` дополнительно содержит `current`, `total` и `hasNext`. Код библиотеки не менялся.

## 0.1.0 — 2026-12-31

- `Navigation::fromResult()` и `PageState` сохраняют состояние прямой навигации для вывода после компонента. Сохранён `Navigation::next()`.
- `PageLinks` формирует окно страниц и соседние ссылки с независимыми `PAGEN_n`. Правила ЧПУ и SEO задают `PageUrlBuilder` и `CanonicalUrlBuilder` приложения.
- До первого релиза удалён `PropsAttribute`. В примерах сериализация и экранирование для HTML перенесены в шаблон.
