# Changelog

All notable changes to the Laravel Euria package will be documented in this file.

## [Unreleased]

### Changed
- Alignement sur l'API Infomaniak actuelle : toutes les routes passent par `{product_id}` (`INFOMANIAK_AI_PRODUCT_ID`) ; chat `POST /2/ai/{product_id}/openai/v1/chat/completions`, embeddings `/2/ai/{product_id}/openai/v1/embeddings`, images `/1/ai/{product_id}/openai/images/generations`.
- `INFOMANIAK_AI_BASE_URL` vaut désormais `https://api.infomaniak.com` (l'ancienne valeur `…/1/ai` reste acceptée).
- Les requêtes de chat envoient `stream: false` (l'API diffuse par défaut) ; le streaming SSE est lu ligne par ligne.
- Transcription audio asynchrone (`batch_id` puis `GET /1/ai/{product_id}/results/{batch_id}`), modèle par défaut `whisper`.
- Images : tailles `1024x1024`, `1024x1792`, `1792x1024`, modèle par défaut `sdxl_lightning` ; `count`/`format` restent des alias de `n`/`size`.
- Les instructions système et l'historique des agents sont désormais envoyés à l'API.
- PHP 8.3+ et Laravel 12/13 (Laravel 10/11 retirés de la CI : avis de sécurité bloquants).

### Added
- `Euria::rerank()` (API compatible Cohere v2), `Euria::models()` (openai, cohere, anthropic), `Euria::products()`.
- Commandes `euria:models` (appel API) et `euria:products`.

### Fixed
- CI « Tests & Quality » : Pint, PHPStan, couverture, `setup-php` bloqué par la politique Actions du dépôt (image PHP officielle).

## [1.0.0] - 2024-01-01

### Added
- Initial release
- Text generation (LLM) with Mixtral, Llama, DeepSeek, Mistral support
- Streaming support with SSE
- Embeddings generation
- Image generation (SDXL, Flux)
- Audio transcription (Whisper STT)
- Agent system with Promptable and RemembersConversations traits
- Tool support for Function Calling
- EuriaFake for testing
- Artisan commands: `make:euria-agent`, `euria:models`, `euria:test`
- Events: RequestSent, ResponseReceived, TokensUsed, StreamChunkReceived
- Full test suite with Pest PHP
- GitHub Actions CI/CD
- PHPStan level 9 compliance
- Laravel Pint formatting
