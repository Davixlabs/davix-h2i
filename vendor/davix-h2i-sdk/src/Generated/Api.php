<?php
// GENERATED from the Davix H2I API contract 3.0.0. Do not edit.
namespace Davix\H2I\Api;

use Davix\H2I\Client;
use Davix\H2I\Response;

/** account */
final class ApiAccount
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/account/activity -- Everything that happened on the customer account, newest first: sign-ins (device, app, address), sign-outs, API key changes, profile changes, privacy requests.
     *
     * @param-field type string one of all|signin|keys|plan|profile|privacy
     * @param-field limit integer min 1 max 100
     * @param-field before integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('account.activity')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function activity(array $params = [], array $options = [])
    {
        return $this->client->call('account.activity', $params, $options);
    }

    /**
     * GET /v1/account/billing -- The customer's billing history and the plans they can move to, read from the membership site with the exact pages to land on.
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('account.billing')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function billing(array $params = [], array $options = [])
    {
        return $this->client->call('account.billing', $params, $options);
    }

    /**
     * GET /v1/account -- The authenticated customer's own real profile: name, email, status and creation date.
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('account')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('account', $params, $options);
    }

    /**
     * GET /v1/account/privacy -- The customer's open and past privacy requests (download my data, delete my account).
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('account.privacy')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function privacy(array $params = [], array $options = [])
    {
        return $this->client->call('account.privacy', $params, $options);
    }

    /**
     * POST /v1/account/privacy -- Open a privacy request: download my data, or delete my account. You get an email with a confirmation link.
     *
     * @param-field type (required) string one of export|erase
     * @param array $params Request parameters keyed by wire name (see $client->schema('account.privacy.request')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function requestPrivacy(array $params = [], array $options = [])
    {
        return $this->client->call('account.privacy.request', $params, $options);
    }

}

/** ai */
final class ApiAi
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function capabilities()
    {
        return new ApiAiCapabilities($this->client);
    }

    public function content()
    {
        return new ApiAiContent($this->client);
    }

    public function documents()
    {
        return new ApiAiDocuments($this->client);
    }

    public function enhancement()
    {
        return new ApiAiEnhancement($this->client);
    }

    public function extraction()
    {
        return new ApiAiExtraction($this->client);
    }

    public function generation()
    {
        return new ApiAiGeneration($this->client);
    }

    public function images()
    {
        return new ApiAiImages($this->client);
    }

    public function models()
    {
        return new ApiAiModels($this->client);
    }

    public function ocr()
    {
        return new ApiAiOcr($this->client);
    }

    /**
     * POST /v1/ai/analyze -- Analyze (generic task runner)
     *
     * @param-field task (required) string
     * @param-field files file
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.analyze')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function analyze(array $params = [], array $options = [])
    {
        return $this->client->call('ai.analyze', $params, $options);
    }

    /**
     * POST /v1/ai/chat -- Chat
     *
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field messages (required) array
     * @param-field generation object
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.chat')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function chat(array $params = [], array $options = [])
    {
        return $this->client->call('ai.chat', $params, $options);
    }

    /**
     * POST /v1/ai/generate -- Generate (image)
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions (required) string
     * @param-field n integer min 1 max 10
     * @param-field aspect_ratio string one of 1:1|16:9|9:16|4:3|3:4|3:2|2:3|21:9
     * @param-field size string one of 512|1K|2K
     * @param-field output_format string one of png|jpeg|webp
     * @param-field negative_prompt string
     * @param-field style string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function generate(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generate', $params, $options);
    }

}

/** ai.capabilities */
final class ApiAiCapabilities
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/ai/capabilities/{feature} -- Feature capability
     *
     * @param-field feature (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.capabilities.{feature}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('ai.capabilities.{feature}', $params, $options);
    }

    /**
     * GET /v1/ai/capabilities -- AI capabilities
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.capabilities')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('ai.capabilities', $params, $options);
    }

}

/** ai.content */
final class ApiAiContent
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/ai/content/alt-text -- Image alt text
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|playful|persuasive
     * @param-field max_length integer min 20 max 250
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.alt-text')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function altText(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.alt-text', $params, $options);
    }

    /**
     * POST /v1/ai/content/caption -- Captions
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|playful|persuasive
     * @param-field max_length integer min 20 max 500
     * @param-field hashtags integer min 0 max 15
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.caption')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function caption(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.caption', $params, $options);
    }

    /**
     * POST /v1/ai/content/cover-letter -- Cover letter writer
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of professional|friendly|enthusiastic|confident|formal
     * @param-field words integer min 100 max 600
     * @param-field job_title string
     * @param-field company string
     * @param-field applicant_name string
     * @param-field recipient string
     * @param-field emphasize array
     * @param-field format string one of plain|html
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.cover-letter')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function coverLetter(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.cover-letter', $params, $options);
    }

    /**
     * POST /v1/ai/content/document -- Document writer
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions (required) string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field kind string one of letter|report|article|proposal|memo|essay|press-release|policy|other
     * @param-field tone string one of neutral|friendly|professional|persuasive|playful
     * @param-field words integer min 50 max 5000
     * @param-field headings boolean
     * @param-field audience string
     * @param-field title string
     * @param-field include_summary boolean
     * @param-field format string one of markdown|plain|html
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.document')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function document(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.document', $params, $options);
    }

    /**
     * POST /v1/ai/content/document-description -- Document description
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|playful|persuasive
     * @param-field max_length integer min 50 max 2000
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field output string one of separate|combined
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.document-description')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function documentDescription(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.document-description', $params, $options);
    }

    /**
     * POST /v1/ai/content/email-reply -- Reply to an email
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|apologetic|firm|enthusiastic
     * @param-field length string one of short|medium|long
     * @param-field points array
     * @param-field sender_name string
     * @param-field recipient_name string
     * @param-field sign_off string
     * @param-field include_subject boolean
     * @param-field variants integer min 1 max 3
     * @param-field format string one of plain|html
     * @param-field max_length integer min 100 max 5000
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.email-reply')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function emailReply(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.email-reply', $params, $options);
    }

    /**
     * POST /v1/ai/content/html-design -- Design to HTML
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field style string one of stylesheet|inline
     * @param-field responsive boolean
     * @param-field lang string
     * @param-field page_title string
     * @param-field semantic boolean
     * @param-field placeholder_images boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.html-design')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function htmlDesign(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.html-design', $params, $options);
    }

    /**
     * POST /v1/ai/content/listing -- Marketplace listing
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field platform string one of generic|ebay|etsy|amazon|facebook|olx|vinted
     * @param-field condition string one of new|like-new|good|fair|for-parts
     * @param-field tone string one of neutral|friendly|professional|persuasive|playful
     * @param-field price string
     * @param-field currency string
     * @param-field tags integer min 0 max 20
     * @param-field bullets integer min 0 max 10
     * @param-field location string
     * @param-field keywords array
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.listing')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function listing(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.listing', $params, $options);
    }

    /**
     * POST /v1/ai/content/product-description -- Product description from images
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|playful|persuasive
     * @param-field max_length integer min 100 max 3000
     * @param-field product_name string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.product-description')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function productDescription(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.product-description', $params, $options);
    }

    /**
     * POST /v1/ai/content/quiz -- Quiz and flashcards
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field type string one of multiple_choice|true_false|short_answer|flashcards|mixed
     * @param-field count integer min 1 max 50
     * @param-field difficulty string one of easy|medium|hard|mixed
     * @param-field choices integer min 2 max 6
     * @param-field shuffle boolean
     * @param-field export string one of none|csv|json|anki
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.quiz')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function quiz(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.quiz', $params, $options);
    }

    /**
     * POST /v1/ai/content/seo -- SEO metadata
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|playful|persuasive
     * @param-field target_keyword string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.seo')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function seo(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.seo', $params, $options);
    }

    /**
     * POST /v1/ai/content/slides -- Slides from a document
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field slides integer min 2 max 40
     * @param-field bullets integer min 1 max 8
     * @param-field notes boolean
     * @param-field audience string
     * @param-field title_slide boolean
     * @param-field tone string one of neutral|friendly|professional|persuasive|playful
     * @param-field max_words_per_bullet integer min 3 max 40
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.slides')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function slides(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.slides', $params, $options);
    }

    /**
     * POST /v1/ai/content/social-post -- Social post from media
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|playful|persuasive
     * @param-field platform string one of twitter|linkedin|facebook|instagram|threads|generic
     * @param-field hashtags integer min 0 max 15
     * @param-field call_to_action boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.social-post')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function socialPost(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.social-post', $params, $options);
    }

    /**
     * POST /v1/ai/content/tags -- Tags
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|playful|persuasive
     * @param-field max integer min 1 max 50
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.tags')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function tags(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.tags', $params, $options);
    }

    /**
     * POST /v1/ai/content/title -- Titles
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of neutral|friendly|professional|playful|persuasive
     * @param-field max_length integer min 10 max 200
     * @param-field alternatives integer min 0 max 5
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.title')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function title(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.title', $params, $options);
    }

    /**
     * POST /v1/ai/content/translate -- Translate text
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field target_language (required) string
     * @param-field source_language string
     * @param-field formality string one of formal|informal|neutral
     * @param-field glossary array
     * @param-field preserve_placeholders boolean
     * @param-field keep_line_breaks boolean
     * @param-field alternatives integer min 0 max 3
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.content.translate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function translate(array $params = [], array $options = [])
    {
        return $this->client->call('ai.content.translate', $params, $options);
    }

}

/** ai.documents */
final class ApiAiDocuments
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/ai/documents/action-items -- Extract action items
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field output string one of separate|combined
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.action-items')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function actionItems(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.action-items', $params, $options);
    }

    /**
     * POST /v1/ai/documents/analyze-contract -- Analyze a contract
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field perspective string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.analyze-contract')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function analyzeContract(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.analyze-contract', $params, $options);
    }

    /**
     * POST /v1/ai/documents/analyze-form -- Analyze forms
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.analyze-form')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function analyzeForm(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.analyze-form', $params, $options);
    }

    /**
     * POST /v1/ai/documents/analyze-risks -- Detect risks and issues
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field domain string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field output string one of separate|combined
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.analyze-risks')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function analyzeRisks(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.analyze-risks', $params, $options);
    }

    /**
     * POST /v1/ai/documents/analyze-table -- Analyze tables
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field table_hint string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.analyze-table')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function analyzeTable(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.analyze-table', $params, $options);
    }

    /**
     * POST /v1/ai/documents/chart -- Chart from a request
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions (required) string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field type string one of bar|line|area|scatter|pie|donut|stacked-bar|grouped-bar|histogram
     * @param-field output string one of png|svg
     * @param-field theme string one of light|dark
     * @param-field width integer min 100 max 4000
     * @param-field height integer min 100 max 4000
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.chart')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function chart(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.chart', $params, $options);
    }

    /**
     * POST /v1/ai/documents/checklist -- Review documents against a checklist
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field checklist (required) array
     * @param-field strictness string one of lenient|normal|strict
     * @param-field pass_threshold number min 0 max 100
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.checklist')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function checklist(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.checklist', $params, $options);
    }

    /**
     * POST /v1/ai/documents/classify -- Classify documents
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field labels array
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.classify')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function classify(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.classify', $params, $options);
    }

    /**
     * POST /v1/ai/documents/column -- AI column
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions (required) string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field column_name string
     * @param-field type string one of text|number|category|boolean
     * @param-field categories array
     * @param-field max_rows integer min 1 max 2000
     * @param-field sheet string
     * @param-field allow_other boolean
     * @param-field reasons boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.column')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function column(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.column', $params, $options);
    }

    /**
     * POST /v1/ai/documents/compare -- Compare versions of a document
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field focus string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.compare')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function compare(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.compare', $params, $options);
    }

    /**
     * POST /v1/ai/documents/compare-offers -- Compare offers
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field criteria array
     * @param-field priorities string
     * @param-field currency string
     * @param-field recommend boolean
     * @param-field period_months integer min 1 max 120
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.compare-offers')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function compareOffers(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.compare-offers', $params, $options);
    }

    /**
     * POST /v1/ai/documents/correct -- Correct grammar and spelling
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field mode string one of grammar|spelling|both
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.correct')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function correct(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.correct', $params, $options);
    }

    /**
     * POST /v1/ai/documents/detect-pii -- Detect personal data
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field types array
     * @param-field mask boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.detect-pii')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function detectPii(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.detect-pii', $params, $options);
    }

    /**
     * POST /v1/ai/documents/detect-type -- Detect document type
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.detect-type')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function detectType(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.detect-type', $params, $options);
    }

    /**
     * POST /v1/ai/documents/entities -- Entities and timeline
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field types array
     * @param-field max_entities integer min 1 max 200
     * @param-field timeline boolean
     * @param-field min_mentions integer min 1 max 20
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.entities')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function entities(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.entities', $params, $options);
    }

    /**
     * POST /v1/ai/documents/extract -- Extract key information
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field fields array
     * @param-field include array
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.extract')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function extract(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.extract', $params, $options);
    }

    /**
     * POST /v1/ai/documents/fill-form -- Fill a PDF form
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field flatten boolean
     * @param-field overwrite boolean
     * @param-field only_fields array
     * @param-field skip_fields array
     * @param-field only_verified boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.fill-form')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function fillForm(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.fill-form', $params, $options);
    }

    /**
     * POST /v1/ai/documents/formula -- Formula helper
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions (required) string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field dialect string one of excel|sheets|libreoffice
     * @param-field mode string one of write|explain|fix
     * @param-field alternatives integer min 0 max 3
     * @param-field locale string one of comma|semicolon
     * @param-field cell_layout string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.formula')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function formula(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.formula', $params, $options);
    }

    /**
     * POST /v1/ai/documents/humanize -- Humanize / change tone
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field tone string one of casual|friendly|professional|formal|confident|simple|warm
     * @param-field strength string one of light|medium|strong
     * @param-field keep_length boolean
     * @param-field audience string
     * @param-field variants integer min 0 max 3
     * @param-field avoid array
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.humanize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function humanize(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.humanize', $params, $options);
    }

    /**
     * POST /v1/ai/documents/insights -- Data insights
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field max_insights integer min 1 max 15
     * @param-field focus string
     * @param-field audience string
     * @param-field charts boolean
     * @param-field sheet string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.insights')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function insights(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.insights', $params, $options);
    }

    /**
     * POST /v1/ai/documents/keywords -- Generate keywords
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field max integer min 1 max 50
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.keywords')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function keywords(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.keywords', $params, $options);
    }

    /**
     * POST /v1/ai/documents/localize -- Translate a localization file
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field target_language (required) string
     * @param-field source_language string
     * @param-field formality string one of formal|informal|neutral
     * @param-field glossary array
     * @param-field max_entries integer min 1 max 1000
     * @param-field context string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.localize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function localize(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.localize', $params, $options);
    }

    /**
     * POST /v1/ai/documents/metadata -- Generate metadata
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.metadata')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function metadata(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.metadata', $params, $options);
    }

    /**
     * POST /v1/ai/documents/mind-map -- Mind map from a document
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field max_depth integer min 1 max 5
     * @param-field max_nodes integer min 5 max 150
     * @param-field root string
     * @param-field branches integer min 2 max 12
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.mind-map')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function mindMap(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.mind-map', $params, $options);
    }

    /**
     * POST /v1/ai/documents/qa -- Document question answering
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field question (required) string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field answer_style string one of concise|detailed
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field output string one of separate|combined
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.qa')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function qa(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.qa', $params, $options);
    }

    /**
     * POST /v1/ai/documents/rename -- Rename files from their content
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field pattern string
     * @param-field separator string one of _|-| |.
     * @param-field lowercase boolean
     * @param-field max_length integer min 20 max 200
     * @param-field keep_extension boolean
     * @param-field rename_files boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.rename')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function rename(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.rename', $params, $options);
    }

    /**
     * POST /v1/ai/documents/resume-match -- Match a resume to a job
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text (required) string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field focus string one of all|skills|experience
     * @param-field must_have_weight number min 1 max 5
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.resume-match')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function resumeMatch(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.resume-match', $params, $options);
    }

    /**
     * POST /v1/ai/documents/rewrite -- Rewrite documents
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field style string one of formal|casual|concise|friendly|academic|marketing|simplified
     * @param-field target_length string one of shorter|same|longer
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.rewrite')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function rewrite(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.rewrite', $params, $options);
    }

    /**
     * POST /v1/ai/documents/split -- Split a mixed scan
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field max_documents integer min 1 max 100
     * @param-field hints string
     * @param-field names string one of title|type|numbered
     * @param-field gaps string one of keep|drop
     * @param-field number_files boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.split')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function split(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.split', $params, $options);
    }

    /**
     * POST /v1/ai/documents/summarize -- Summarize documents
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field length string one of short|medium|long
     * @param-field style string one of paragraph|bullets
     * @param-field focus string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field output string one of separate|combined
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.summarize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function summarize(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.summarize', $params, $options);
    }

    /**
     * POST /v1/ai/documents/title -- Generate a title
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field max_length integer min 10 max 200
     * @param-field alternatives integer min 0 max 5
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field output string one of separate|combined
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.title')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function title(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.title', $params, $options);
    }

    /**
     * POST /v1/ai/documents/transform -- Data from a request
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions (required) string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field to string one of csv|tsv|json|xlsx
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.transform')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function transform(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.transform', $params, $options);
    }

    /**
     * POST /v1/ai/documents/translate -- Translate documents
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field target_language (required) string
     * @param-field source_language string
     * @param-field glossary array
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.translate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function translate(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.translate', $params, $options);
    }

    /**
     * POST /v1/ai/documents/translate-layout -- Translate a PDF and keep its layout
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field target_language (required) string
     * @param-field source_language string
     * @param-field glossary array
     * @param-field skip_numbers boolean
     * @param-field min_font_size number min 4 max 14
     * @param-field dpi integer min 100 max 300
     * @param-field remove_original boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.documents.translate-layout')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function translateLayout(array $params = [], array $options = [])
    {
        return $this->client->call('ai.documents.translate-layout', $params, $options);
    }

}

/** ai.enhancement */
final class ApiAiEnhancement
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/ai/enhancement/colorize -- AI colorization
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field strength string one of low|medium|high
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.enhancement.colorize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function colorize(array $params = [], array $options = [])
    {
        return $this->client->call('ai.enhancement.colorize', $params, $options);
    }

    /**
     * POST /v1/ai/enhancement/deblur -- AI deblurring
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field strength string one of low|medium|high
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.enhancement.deblur')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function deblur(array $params = [], array $options = [])
    {
        return $this->client->call('ai.enhancement.deblur', $params, $options);
    }

    /**
     * POST /v1/ai/enhancement/denoise -- AI denoising
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field strength string one of low|medium|high
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.enhancement.denoise')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function denoise(array $params = [], array $options = [])
    {
        return $this->client->call('ai.enhancement.denoise', $params, $options);
    }

    /**
     * POST /v1/ai/enhancement/face -- Face restoration
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field strength string one of low|medium|high
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.enhancement.face')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function face(array $params = [], array $options = [])
    {
        return $this->client->call('ai.enhancement.face', $params, $options);
    }

    /**
     * POST /v1/ai/enhancement/restore -- AI restoration
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field strength string one of low|medium|high
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.enhancement.restore')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function restore(array $params = [], array $options = [])
    {
        return $this->client->call('ai.enhancement.restore', $params, $options);
    }

    /**
     * POST /v1/ai/enhancement/upscale -- AI upscaling
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field scale number one of 2|4
     * @param-field strength string one of low|medium|high
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.enhancement.upscale')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function upscale(array $params = [], array $options = [])
    {
        return $this->client->call('ai.enhancement.upscale', $params, $options);
    }

}

/** ai.extraction */
final class ApiAiExtraction
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/ai/extraction/bank-statement -- Extract a bank statement
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.bank-statement')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function bankStatement(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.bank-statement', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/business-card -- Extract a business card
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.business-card')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function businessCard(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.business-card', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/custom -- Extract with your own JSON Schema
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field json_schema (required) string
     * @param-field strict boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.custom')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function custom(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.custom', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/expense-report -- Expense report
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field currency string
     * @param-field categories array
     * @param-field purpose string
     * @param-field group_by string one of category|date|merchant|none
     * @param-field include_tax boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.expense-report')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function expenseReport(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.expense-report', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/id-document -- Extract an ID document
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.id-document')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function idDocument(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.id-document', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/invoice -- Extract an invoice
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.invoice')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function invoice(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.invoice', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/payslip -- Extract a payslip
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.payslip')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function payslip(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.payslip', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/purchase-order -- Extract a purchase order
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.purchase-order')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function purchaseOrder(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.purchase-order', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/receipt -- Extract a receipt
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.receipt')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function receipt(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.receipt', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/resume -- Extract a resume/CV
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.resume')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function resume(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.resume', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/shipping-label -- Extract a shipping label
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.shipping-label')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function shippingLabel(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.shipping-label', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/tax-form -- Extract a tax form
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field mask_ids boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.tax-form')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function taxForm(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.tax-form', $params, $options);
    }

    /**
     * POST /v1/ai/extraction/utility-bill -- Extract a utility bill
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.extraction.utility-bill')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function utilityBill(array $params = [], array $options = [])
    {
        return $this->client->call('ai.extraction.utility-bill', $params, $options);
    }

}

/** ai.generation */
final class ApiAiGeneration
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/ai/generation/background -- Background generation
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions (required) string
     * @param-field n integer min 1 max 10
     * @param-field aspect_ratio string one of 1:1|16:9|9:16|4:3|3:4|3:2|2:3|21:9
     * @param-field size string one of 512|1K|2K
     * @param-field output_format string one of png|jpeg|webp
     * @param-field keep_subject boolean
     * @param-field style string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.background')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function background(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.background', $params, $options);
    }

    /**
     * POST /v1/ai/generation/edit -- AI image editing
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions (required) string
     * @param-field mode string one of edit|replace-background|remove-object|replace-object|generative-fill
     * @param-field target string
     * @param-field region object
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.edit')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function edit(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.edit', $params, $options);
    }

    /**
     * POST /v1/ai/generation/erase -- AI object eraser
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field target string
     * @param-field region object
     * @param-field fill string one of natural|plain
     * @param-field remove_shadows boolean
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.erase')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function erase(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.erase', $params, $options);
    }

    /**
     * POST /v1/ai/generation/expand -- Outpainting / image expansion
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field top integer min 0 max 2048
     * @param-field right integer min 0 max 2048
     * @param-field bottom integer min 0 max 2048
     * @param-field left integer min 0 max 2048
     * @param-field target_aspect_ratio string one of 1:1|16:9|9:16|4:3|3:4|3:2|2:3|21:9
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.expand')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function expand(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.expand', $params, $options);
    }

    /**
     * POST /v1/ai/generation/generate -- Text to image
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions (required) string
     * @param-field n integer min 1 max 10
     * @param-field aspect_ratio string one of 1:1|16:9|9:16|4:3|3:4|3:2|2:3|21:9
     * @param-field size string one of 512|1K|2K
     * @param-field output_format string one of png|jpeg|webp
     * @param-field negative_prompt string
     * @param-field style string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.generate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function generate(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.generate', $params, $options);
    }

    /**
     * POST /v1/ai/generation/logo -- AI logo maker
     *
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field name (required) string
     * @param-field tagline string
     * @param-field style string one of minimal|modern|playful|elegant|bold|vintage|tech|organic
     * @param-field colors array
     * @param-field symbol string
     * @param-field layout string one of stacked|horizontal|mark-only
     * @param-field background string one of transparent|white|black|color
     * @param-field background_color string
     * @param-field text_color string
     * @param-field font string one of sans|serif|mono|rounded
     * @param-field width integer min 256 max 2048
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.logo')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function logo(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.logo', $params, $options);
    }

    /**
     * POST /v1/ai/generation/portrait -- Portrait styles
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field style string one of professional-headshot|linkedin|passport-style|studio|cinematic|oil-painting|watercolor|anime|cartoon|pencil-sketch|vintage|custom
     * @param-field custom_style string
     * @param-field background string one of keep|neutral|office|outdoor|studio-gray|white|custom
     * @param-field background_note string
     * @param-field outfit string
     * @param-field likeness string one of high|medium
     * @param-field crop string one of head-shoulders|bust|full
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.portrait')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function portrait(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.portrait', $params, $options);
    }

    /**
     * POST /v1/ai/generation/poster -- Poster / banner generation
     *
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field title (required) string
     * @param-field subtitle string
     * @param-field details array
     * @param-field size string one of a4|a3|letter|tabloid|custom
     * @param-field width integer min 256 max 4096
     * @param-field height integer min 256 max 4096
     * @param-field orientation string one of portrait|landscape
     * @param-field text_color string
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.poster')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function poster(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.poster', $params, $options);
    }

    /**
     * POST /v1/ai/generation/product -- AI product photography
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field n integer min 1 max 10
     * @param-field aspect_ratio string one of 1:1|16:9|9:16|4:3|3:4|3:2|2:3|21:9
     * @param-field size string one of 512|1K|2K
     * @param-field output_format string one of png|jpeg|webp
     * @param-field scene string
     * @param-field background string one of studio-white|gradient|lifestyle|custom
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.product')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function product(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.product', $params, $options);
    }

    /**
     * POST /v1/ai/generation/remove-background -- AI background removal
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field output string one of cutout|mask
     * @param-field tolerance number min 1 max 100
     * @param-field feather number min 0 max 20
     * @param-field shrink integer min 0 max 10
     * @param-field background_color string
     * @param-field trim boolean
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.remove-background')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function removeBackground(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.remove-background', $params, $options);
    }

    /**
     * POST /v1/ai/generation/sketch -- Sketch to image / room redesign / try-on
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field mode string one of sketch|room|try-on
     * @param-field style string
     * @param-field keep_layout boolean
     * @param-field strength string one of low|medium|high
     * @param-field room_type string
     * @param-field palette array
     * @param-field garment_note string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.sketch')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function sketch(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.sketch', $params, $options);
    }

    /**
     * POST /v1/ai/generation/social -- Social media image
     *
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field platform string one of instagram-square|instagram-story|twitter|facebook|linkedin|pinterest
     * @param-field headline string
     * @param-field subheadline string
     * @param-field text_position string one of top|center|bottom
     * @param-field text_color string
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.social')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function social(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.social', $params, $options);
    }

    /**
     * POST /v1/ai/generation/style -- AI style transfer
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field style string
     * @param-field strength string one of low|medium|high
     * @param-field preserve string one of structure|colors|subject|none
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.style')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function style(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.style', $params, $options);
    }

    /**
     * POST /v1/ai/generation/thumbnail -- Thumbnail generation
     *
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field title (required) string
     * @param-field subtitle string
     * @param-field platform string one of youtube|blog|generic
     * @param-field text_position string one of top|center|bottom
     * @param-field text_color string
     * @param-field n integer min 1 max 4
     * @param-field output_format string one of png|jpeg|webp
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.thumbnail')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function thumbnail(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.thumbnail', $params, $options);
    }

    /**
     * POST /v1/ai/generation/variations -- Image variations
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field instructions string
     * @param-field n integer min 1 max 10
     * @param-field aspect_ratio string one of 1:1|16:9|9:16|4:3|3:4|3:2|2:3|21:9
     * @param-field size string one of 512|1K|2K
     * @param-field output_format string one of png|jpeg|webp
     * @param-field strength string one of low|medium|high
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field seed integer min 0 max 2147483647
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.generation.variations')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function variations(array $params = [], array $options = [])
    {
        return $this->client->call('ai.generation.variations', $params, $options);
    }

}

/** ai.images */
final class ApiAiImages
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/ai/images/caption -- Caption an image
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field max_length integer min 20 max 500
     * @param-field tone string one of neutral|friendly|professional|playful
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.caption')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function caption(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.caption', $params, $options);
    }

    /**
     * POST /v1/ai/images/classify -- Classify an image
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field labels array
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.classify')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function classify(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.classify', $params, $options);
    }

    /**
     * POST /v1/ai/images/describe -- Describe an image
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field detail string one of brief|standard|detailed
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.describe')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function describe(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.describe', $params, $options);
    }

    /**
     * POST /v1/ai/images/extract -- Image to JSON
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field fields array
     * @param-field include array
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.extract')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function extract(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.extract', $params, $options);
    }

    /**
     * POST /v1/ai/images/font -- Identify a font
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field max_candidates integer min 1 max 10
     * @param-field prefer string one of any|free|system
     * @param-field category string one of any|serif|sans-serif|monospace|display|handwriting
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.font')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function font(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.font', $params, $options);
    }

    /**
     * POST /v1/ai/images/moderate -- Moderate an image
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field categories array
     * @param-field strictness string one of low|medium|high
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.moderate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function moderate(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.moderate', $params, $options);
    }

    /**
     * POST /v1/ai/images/objects -- Identify objects
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field max integer min 1 max 100
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.objects')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function objects(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.objects', $params, $options);
    }

    /**
     * POST /v1/ai/images/prompt -- Image to prompt
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field target string one of generic|midjourney|stable-diffusion|dall-e|flux
     * @param-field detail string one of short|medium|long
     * @param-field variants integer min 0 max 3
     * @param-field negative boolean
     * @param-field include_style boolean
     * @param-field max_words integer min 10 max 300
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.prompt')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function prompt(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.prompt', $params, $options);
    }

    /**
     * POST /v1/ai/images/qa -- Visual question answering
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field question (required) string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field answer_style string one of concise|detailed
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.qa')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function qa(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.qa', $params, $options);
    }

    /**
     * POST /v1/ai/images/scene -- Understand a scene
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.scene')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function scene(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.scene', $params, $options);
    }

    /**
     * POST /v1/ai/images/tags -- Tag an image
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field max integer min 1 max 50
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.tags')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function tags(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.tags', $params, $options);
    }

    /**
     * POST /v1/ai/images/translate -- Translate text in an image
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field target_language (required) string
     * @param-field source_language string
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.images.translate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function translate(array $params = [], array $options = [])
    {
        return $this->client->call('ai.images.translate', $params, $options);
    }

}

/** ai.models */
final class ApiAiModels
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/ai/models/{model} -- Model detail
     *
     * @param-field model (required) string
     * @param-field include string one of endpoints
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.models.{model}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('ai.models.{model}', $params, $options);
    }

    /**
     * GET /v1/ai/models -- List models
     *
     * @param-field input_modality string
     * @param-field output_modality string one of text|image|audio
     * @param-field supports string
     * @param-field structured_output boolean
     * @param-field task string
     * @param-field q string
     * @param-field limit integer min 1 max 500
     * @param-field offset integer min 0 max 100000
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.models')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('ai.models', $params, $options);
    }

}

/** ai.ocr */
final class ApiAiOcr
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/ai/ocr/chart -- Chart understanding
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.chart')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function chart(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.chart', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/correct -- OCR correction
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field mode string one of grammar|spelling|both
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.correct')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function correct(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.correct', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/detect-language -- Detect the language of an image or scan
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.detect-language')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function detectLanguage(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.detect-language', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/extract -- Image to structured JSON
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field fields array
     * @param-field include array
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.extract')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function extract(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.extract', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/formula-table -- Formula or table picture to file
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field target string one of auto|latex|markdown|csv|html
     * @param-field header boolean
     * @param-field keep_empty boolean
     * @param-field display boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.formula-table')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function formulaTable(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.formula-table', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/handwriting -- Handwriting interpretation
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.handwriting')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function handwriting(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.handwriting', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/layout -- Document layout understanding
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.layout')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function layout(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.layout', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/math -- Math solver
     *
     * @param-field files file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field text string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field steps boolean
     * @param-field level string one of school|high-school|university
     * @param-field format string one of plain|latex
     * @param-field verify boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.math')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function math(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.math', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/qa -- Visual question answering (documents)
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field question (required) string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field answer_style string one of concise|detailed
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.qa')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function qa(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.qa', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/screenshot -- Screenshot understanding
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.screenshot')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function screenshot(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.screenshot', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/text -- Image to text (OCR)
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field min_confidence number min 0 max 100
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.text')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function text(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.text', $params, $options);
    }

    /**
     * POST /v1/ai/ocr/understand -- Document text understanding
     *
     * @param-field files (required) file
     * @param-field model string
     * @param-field on_unsupported string one of error|ignore
     * @param-field fallback boolean
     * @param-field generation string
     * @param-field instructions string
     * @param-field language string
     * @param-field quality string one of standard|high
     * @param-field strategy string one of auto|local|vision
     * @param-field pages string
     * @param-field grounding string one of strict|flag|off
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field presetId string
     * @param-field validate_only boolean
     * @param-field app string
     * @param-field source_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('ai.ocr.understand')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function understand(array $params = [], array $options = [])
    {
        return $this->client->call('ai.ocr.understand', $params, $options);
    }

}

/** certificates */
final class ApiCertificates
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/certificates -- Store a signing certificate
     *
     * @param-field name (required) string
     * @param-field certPem (required) string
     * @param-field keyPem (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('certificates.post')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function create(array $params = [], array $options = [])
    {
        return $this->client->call('certificates.post', $params, $options);
    }

    /**
     * DELETE /v1/certificates/{id} -- Delete a stored certificate
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('certificates.{id}.delete')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function delete(array $params = [], array $options = [])
    {
        return $this->client->call('certificates.{id}.delete', $params, $options);
    }

    /**
     * GET /v1/certificates/{id} -- One stored certificate
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('certificates.{id}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('certificates.{id}', $params, $options);
    }

    /**
     * GET /v1/certificates -- List stored certificates
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('certificates')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('certificates', $params, $options);
    }

}

/** data */
final class ApiData
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/data/aggregate -- Group and pivot data
     *
     * @param-field file (required) file
     * @param-field group_by string
     * @param-field aggregations string
     * @param-field pivot string
     * @param-field sort string
     * @param-field limit integer min 1 max 200000
     * @param-field totals boolean
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.aggregate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function aggregate(array $params = [], array $options = [])
    {
        return $this->client->call('data.aggregate', $params, $options);
    }

    /**
     * POST /v1/data/anonymize -- Anonymize data
     *
     * @param-field file (required) file
     * @param-field rules string
     * @param-field detect boolean
     * @param-field salt string
     * @param-field seed integer min 0 max 2147483647
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.anonymize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function anonymize(array $params = [], array $options = [])
    {
        return $this->client->call('data.anonymize', $params, $options);
    }

    /**
     * POST /v1/data/bank -- Bank file convert
     *
     * @param-field file (required) file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field from string one of auto|ofx|qif|mt940|camt053|table
     * @param-field to string one of table|qif|ofx|camt053
     * @param-field table_format string one of csv|tsv|xlsx|json|ndjson|md|html
     * @param-field date_order string one of auto|dmy|mdy|ymd
     * @param-field decimal string one of auto|dot|comma
     * @param-field date_column string
     * @param-field amount_column string
     * @param-field debit_column string
     * @param-field credit_column string
     * @param-field description_column string
     * @param-field payee_column string
     * @param-field reference_column string
     * @param-field balance_column string
     * @param-field type_column string
     * @param-field currency_column string
     * @param-field currency string
     * @param-field account string
     * @param-field bank_id string
     * @param-field negate boolean
     * @param-field direction string one of all|credit|debit
     * @param-field since string
     * @param-field until string
     * @param-field sort string one of file|date|date_desc
     * @param-field include_balance boolean
     * @param-field include_account boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.bank')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function bank(array $params = [], array $options = [])
    {
        return $this->client->call('data.bank', $params, $options);
    }

    /**
     * POST /v1/data/calendar -- Calendar file
     *
     * @param-field file file
     * @param-field action string one of auto|read|create
     * @param-field events array
     * @param-field mapping object
     * @param-field timezone string
     * @param-field from_date string
     * @param-field to_date string
     * @param-field expand boolean
     * @param-field max_events integer min 1 max 10000
     * @param-field sort string one of start|none
     * @param-field calendar_name string
     * @param-field default_duration_minutes integer min 1 max 10080
     * @param-field reminder_minutes integer min 0 max 40320
     * @param-field all_day boolean
     * @param-field all_day_end_inclusive boolean
     * @param-field method string one of PUBLISH|REQUEST|CANCEL
     * @param-field uid_domain string
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.calendar')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function calendar(array $params = [], array $options = [])
    {
        return $this->client->call('data.calendar', $params, $options);
    }

    /**
     * POST /v1/data/clean -- Clean a data file
     *
     * @param-field file (required) file
     * @param-field trim boolean
     * @param-field collapse_spaces boolean
     * @param-field blank_markers boolean
     * @param-field blank_values string
     * @param-field remove_empty_rows boolean
     * @param-field remove_empty_columns boolean
     * @param-field dedupe boolean
     * @param-field dedupe_on string
     * @param-field headers string one of keep|trim|snake|lower|upper|title
     * @param-field text_case string one of keep|lower|upper|title
     * @param-field case_columns string
     * @param-field fix_numbers boolean
     * @param-field fix_dates boolean
     * @param-field day_first boolean
     * @param-field fill_empty string
     * @param-field fill_columns string
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.clean')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function clean(array $params = [], array $options = [])
    {
        return $this->client->call('data.clean', $params, $options);
    }

    /**
     * POST /v1/data/config -- Config convert
     *
     * @param-field file (required) file
     * @param-field other file
     * @param-field from string one of auto|json|yaml|toml|ini|env|properties
     * @param-field to (required) string one of json|yaml|toml|ini|env|properties
     * @param-field section string
     * @param-field flatten boolean
     * @param-field expand_keys boolean
     * @param-field separator string
     * @param-field sort_keys boolean
     * @param-field drop_null boolean
     * @param-field infer_types boolean
     * @param-field interpolate boolean
     * @param-field redact_secrets boolean
     * @param-field redact_with string
     * @param-field secret_pattern string
     * @param-field uppercase_keys boolean
     * @param-field env_prefix string
     * @param-field export boolean
     * @param-field quote_style string one of quoted|plain|auto
     * @param-field array_style string one of index|comma|json
     * @param-field indent integer min 1 max 8
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.config')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function config(array $params = [], array $options = [])
    {
        return $this->client->call('data.config', $params, $options);
    }

    /**
     * POST /v1/data/contacts -- Contact cards
     *
     * @param-field file file
     * @param-field action string one of auto|read|create
     * @param-field contacts array
     * @param-field mapping object
     * @param-field version string one of 3.0|4.0
     * @param-field name_order string one of first_last|last_first
     * @param-field sort string one of name|none
     * @param-field dedupe boolean
     * @param-field phone_type string one of cell|work|home|voice|fax
     * @param-field email_type string one of internet|work|home
     * @param-field address_type string one of home|work
     * @param-field default_country_code string
     * @param-field max_contacts integer min 1 max 100000
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.contacts')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contacts(array $params = [], array $options = [])
    {
        return $this->client->call('data.contacts', $params, $options);
    }

    /**
     * POST /v1/data/convert -- Convert between structured-data formats
     *
     * @param-field file (required) file
     * @param-field to (required) string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field infer_types boolean
     * @param-field columns string
     * @param-field filter string
     * @param-field sort string
     * @param-field limit integer min 0 max 200000
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.convert')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function convert(array $params = [], array $options = [])
    {
        return $this->client->call('data.convert', $params, $options);
    }

    /**
     * POST /v1/data/diff -- Compare two data files
     *
     * @param-field file (required) file
     * @param-field other (required) file
     * @param-field key string
     * @param-field sheet string
     * @param-field flatten boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field file_url string
     * @param-field other_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.diff')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function diff(array $params = [], array $options = [])
    {
        return $this->client->call('data.diff', $params, $options);
    }

    /**
     * POST /v1/data/fuzzy-match -- Fuzzy match
     *
     * @param-field file (required) file
     * @param-field other file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field other_sheet string
     * @param-field left_columns (required) array
     * @param-field right_columns array
     * @param-field weights array
     * @param-field algorithm string one of levenshtein|jaro-winkler|trigram|token-sort|token-set|phonetic
     * @param-field threshold number min 0 max 100
     * @param-field column_threshold number min 0 max 100
     * @param-field ignore_case boolean
     * @param-field strip_accents boolean
     * @param-field strip_punctuation boolean
     * @param-field remove_words array
     * @param-field block string one of none|first-letter|prefix-3|soundex|token
     * @param-field best_only boolean
     * @param-field max_matches integer min 1 max 20
     * @param-field one_to_one boolean
     * @param-field output string one of matches|all-left|unmatched-left|unmatched-right
     * @param-field dedupe_output string one of all|unique|duplicates
     * @param-field score_column string
     * @param-field right_prefix string
     * @param-field group_column string
     * @param-field to string one of csv|tsv|xlsx|json
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.fuzzy-match')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function fuzzyMatch(array $params = [], array $options = [])
    {
        return $this->client->call('data.fuzzy-match', $params, $options);
    }

    /**
     * POST /v1/data/generate -- Generate sample data
     *
     * @param-field template string one of customers|orders|products|employees|transactions
     * @param-field rows integer min 1 max 10000
     * @param-field columns string
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field seed integer min 0 max 2147483647
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.generate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function generate(array $params = [], array $options = [])
    {
        return $this->client->call('data.generate', $params, $options);
    }

    /**
     * POST /v1/data/geo -- Map data convert
     *
     * @param-field file (required) file
     * @param-field to string one of geojson|kml|gpx|csv|wkt
     * @param-field lat_column string
     * @param-field lon_column string
     * @param-field geometry_column string
     * @param-field from_crs string one of 4326|3857
     * @param-field to_crs string one of 4326|3857
     * @param-field bbox string
     * @param-field simplify number min 0 max 100000
     * @param-field precision integer min 0 max 10
     * @param-field elevation boolean
     * @param-field keep_properties array
     * @param-field drop_properties array
     * @param-field name_property string
     * @param-field title string
     * @param-field pretty boolean
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field formula_safe boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.geo')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function geo(array $params = [], array $options = [])
    {
        return $this->client->call('data.geo', $params, $options);
    }

    /**
     * POST /v1/data/localization -- Localization file convert
     *
     * @param-field files (required) file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field from string one of auto|table|json|arb|po|xliff|android|strings|properties|yaml
     * @param-field to string one of table|json|arb|po|xliff|android|strings|properties|yaml
     * @param-field table_format string one of csv|tsv|xlsx|json|ndjson|md|html
     * @param-field languages array
     * @param-field source_language string
     * @param-field language string
     * @param-field key_column string
     * @param-field separator string
     * @param-field flat boolean
     * @param-field indent integer min 1 max 8
     * @param-field sort_keys boolean
     * @param-field empty_values string one of keep|drop|fill
     * @param-field check boolean
     * @param-field keep_comments boolean
     * @param-field key_prefix string
     * @param-field strip_prefix string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.localization')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function localization(array $params = [], array $options = [])
    {
        return $this->client->call('data.localization', $params, $options);
    }

    /**
     * POST /v1/data/logs -- Parse logs
     *
     * @param-field file (required) file
     * @param-field format string one of auto|access|syslog|json|logfmt|custom
     * @param-field pattern string
     * @param-field year integer min 1970 max 2100
     * @param-field max_lines integer min 1 max 1000000
     * @param-field since string
     * @param-field until string
     * @param-field status array
     * @param-field level array
     * @param-field contains string
     * @param-field exclude string
     * @param-field exclude_bots boolean
     * @param-field fields array
     * @param-field split_request boolean
     * @param-field parse_dates boolean
     * @param-field line_numbers boolean
     * @param-field keep_unparsed boolean
     * @param-field sort string one of file|time|time_desc
     * @param-field summary boolean
     * @param-field top integer min 1 max 100
     * @param-field to string one of csv|tsv|xlsx|json|ndjson|md|html
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.logs')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function logs(array $params = [], array $options = [])
    {
        return $this->client->call('data.logs', $params, $options);
    }

    /**
     * POST /v1/data/merge -- Merge several data files into one
     *
     * @param-field files (required) file
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field mode string one of append|join
     * @param-field on string
     * @param-field join_type string one of inner|left|right|outer
     * @param-field source_column string
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field infer_types boolean
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.merge')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function merge(array $params = [], array $options = [])
    {
        return $this->client->call('data.merge', $params, $options);
    }

    /**
     * POST /v1/data/outliers -- Find outliers and trend
     *
     * @param-field file (required) file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field columns array
     * @param-field method string one of zscore|mad|iqr
     * @param-field threshold number min 0.1 max 100
     * @param-field side string one of both|high|low
     * @param-field group_by array
     * @param-field min_values integer min 3 max 1000
     * @param-field ignore_zeros boolean
     * @param-field trend string one of none|linear|moving_average|exponential
     * @param-field x_column string
     * @param-field window integer min 2 max 1000
     * @param-field alpha number min 0.01 max 1
     * @param-field forecast integer min 0 max 1000
     * @param-field output string one of annotate|outliers|summary
     * @param-field add_scores boolean
     * @param-field flag_column string
     * @param-field to string one of csv|tsv|xlsx|json|ndjson|md|html
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.outliers')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function outliers(array $params = [], array $options = [])
    {
        return $this->client->call('data.outliers', $params, $options);
    }

    /**
     * POST /v1/data/path-query -- JSON / XML query
     *
     * @param-field file (required) file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field query string
     * @param-field queries array
     * @param-field mode string one of all|first|last|count|exists
     * @param-field max_results integer min 1 max 200000
     * @param-field default string
     * @param-field include_paths boolean
     * @param-field include_types boolean
     * @param-field flatten_results boolean
     * @param-field unique boolean
     * @param-field sort string one of asc|desc
     * @param-field strict boolean
     * @param-field to string one of csv|tsv|xlsx|json|ndjson|md|html
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.path-query')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function pathQuery(array $params = [], array $options = [])
    {
        return $this->client->call('data.path-query', $params, $options);
    }

    /**
     * POST /v1/data/profile -- Profile a data file
     *
     * @param-field file (required) file
     * @param-field columns string
     * @param-field top integer min 0 max 50
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.profile')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function profile(array $params = [], array $options = [])
    {
        return $this->client->call('data.profile', $params, $options);
    }

    /**
     * POST /v1/data/query -- Query data files with SQL
     *
     * @param-field files (required) file
     * @param-field query (required) string
     * @param-field tables string
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field infer_types boolean
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.query')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function query(array $params = [], array $options = [])
    {
        return $this->client->call('data.query', $params, $options);
    }

    /**
     * POST /v1/data/repair-json -- Repair JSON
     *
     * @param-field file file
     * @param-field text string
     * @param-field output string one of json|ndjson|compact
     * @param-field indent integer min 0 max 8
     * @param-field pick integer min 1 max 1000
     * @param-field sort_keys boolean
     * @param-field ascii boolean
     * @param-field extract boolean
     * @param-field comments boolean
     * @param-field quotes boolean
     * @param-field keys boolean
     * @param-field words boolean
     * @param-field commas boolean
     * @param-field close boolean
     * @param-field many boolean
     * @param-field strict_numbers boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.repair-json')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function repairJson(array $params = [], array $options = [])
    {
        return $this->client->call('data.repair-json', $params, $options);
    }

    /**
     * POST /v1/data/reshape -- Reshape
     *
     * @param-field file (required) file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field operation string one of unpivot|pivot|transpose
     * @param-field id_columns array
     * @param-field value_columns array
     * @param-field variable_name string
     * @param-field value_name string
     * @param-field skip_empty boolean
     * @param-field index array
     * @param-field pivot_column string
     * @param-field values array
     * @param-field aggregate string one of first|last|sum|mean|count|min|max|median|concat|count_distinct
     * @param-field fill string
     * @param-field sort_columns boolean
     * @param-field column_prefix string
     * @param-field separator string
     * @param-field totals boolean
     * @param-field total_label string
     * @param-field header_column boolean
     * @param-field first_column_name string
     * @param-field to string one of csv|tsv|xlsx|json|ndjson|md|html
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.reshape')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function reshape(array $params = [], array $options = [])
    {
        return $this->client->call('data.reshape', $params, $options);
    }

    /**
     * POST /v1/data/split -- Split a data file
     *
     * @param-field file (required) file
     * @param-field rows integer min 1 max 200000
     * @param-field parts integer min 2 max 100
     * @param-field by string
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.split')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function split(array $params = [], array $options = [])
    {
        return $this->client->call('data.split', $params, $options);
    }

    /**
     * POST /v1/data/styled-excel -- Styled Excel report
     *
     * @param-field file (required) file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field sheet_name string
     * @param-field title string
     * @param-field subtitle string
     * @param-field theme string one of blue|green|red|purple|orange|teal|dark|mono
     * @param-field header_color string
     * @param-field header_text_color string
     * @param-field zebra boolean
     * @param-field zebra_color string
     * @param-field borders string one of none|header|all
     * @param-field freeze_header boolean
     * @param-field freeze_columns integer min 0 max 10
     * @param-field autofilter boolean
     * @param-field column_width string
     * @param-field max_column_width integer min 10 max 100
     * @param-field number_formats object
     * @param-field date_format string
     * @param-field totals array
     * @param-field totals_label string
     * @param-field color_scale array
     * @param-field data_bars array
     * @param-field highlight_rules array
     * @param-field wrap_text boolean
     * @param-field font string
     * @param-field font_size integer min 6 max 40
     * @param-field header_height number min 10 max 120
     * @param-field as_table boolean
     * @param-field table_style string
     * @param-field orientation string one of auto|portrait|landscape
     * @param-field repeat_header boolean
     * @param-field author string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.styled-excel')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function styledExcel(array $params = [], array $options = [])
    {
        return $this->client->call('data.styled-excel', $params, $options);
    }

    /**
     * POST /v1/data/transform -- Transform a data file with a list of operations
     *
     * @param-field file (required) file
     * @param-field to string one of xlsx|ods|md|html|xls|csv|json|xml|tsv|ndjson|yaml|toml|sql
     * @param-field operations array
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field pretty boolean
     * @param-field dateFormat string
     * @param-field infer_types boolean
     * @param-field columns string
     * @param-field filter string
     * @param-field sort string
     * @param-field limit integer min 0 max 200000
     * @param-field formula_safe boolean
     * @param-field rootName string
     * @param-field rowName string
     * @param-field table string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.transform')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function transform(array $params = [], array $options = [])
    {
        return $this->client->call('data.transform', $params, $options);
    }

    /**
     * POST /v1/data/validate -- Validate a data file against a JSON Schema
     *
     * @param-field file (required) file
     * @param-field schema (required) string
     * @param-field target string one of auto|rows|document
     * @param-field sheet string
     * @param-field dateFormat string
     * @param-field header boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.validate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function validate(array $params = [], array $options = [])
    {
        return $this->client->call('data.validate', $params, $options);
    }

    /**
     * POST /v1/data/validate-fields -- Validate contact fields
     *
     * @param-field file (required) file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field fields (required) object
     * @param-field country string
     * @param-field filter string one of all|valid|invalid
     * @param-field require string one of all|any
     * @param-field normalize boolean
     * @param-field add_flags boolean
     * @param-field add_reasons boolean
     * @param-field valid_suffix string
     * @param-field reason_suffix string
     * @param-field row_column string
     * @param-field empty_is_valid boolean
     * @param-field trim boolean
     * @param-field assume_https boolean
     * @param-field allow_local_email boolean
     * @param-field dedupe boolean
     * @param-field to string one of csv|tsv|xlsx|json|ndjson|md|html
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.validate-fields')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function validateFields(array $params = [], array $options = [])
    {
        return $this->client->call('data.validate-fields', $params, $options);
    }

    /**
     * POST /v1/data/workbooks -- Split / combine workbooks
     *
     * @param-field files (required) file
     * @param-field operation string one of split|combine
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field sheets array
     * @param-field format string one of xlsx|csv|tsv|json|ndjson|md|html
     * @param-field name_by string one of sheet|file-sheet|index
     * @param-field prefix string
     * @param-field skip_empty boolean
     * @param-field mode string one of sheets|append
     * @param-field sheet_names string one of auto|sheet|file|file-sheet
     * @param-field columns string one of all|common
     * @param-field source_column string
     * @param-field sheet_name string
     * @param-field to string one of xlsx|csv|json
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('data.workbooks')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function workbooks(array $params = [], array $options = [])
    {
        return $this->client->call('data.workbooks', $params, $options);
    }

}

/** documents */
final class ApiDocuments
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/documents/accessibility -- Accessibility audit
     *
     * @param-field file file
     * @param-field html string
     * @param-field level string one of A|AA|AAA
     * @param-field min_impact string one of minor|moderate|serious|critical
     * @param-field only array
     * @param-field skip array
     * @param-field fragment boolean
     * @param-field include_passed boolean
     * @param-field include_snippet boolean
     * @param-field include_selector boolean
     * @param-field max_issues integer min 1 max 2000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.accessibility')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function accessibility(array $params = [], array $options = [])
    {
        return $this->client->call('documents.accessibility', $params, $options);
    }

    /**
     * POST /v1/documents/archive-create -- Create a ZIP
     *
     * @param-field files (required) file
     * @param-field names array
     * @param-field folder string
     * @param-field level integer min 0 max 9
     * @param-field comment string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.archive-create')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function archiveCreate(array $params = [], array $options = [])
    {
        return $this->client->call('documents.archive-create', $params, $options);
    }

    /**
     * POST /v1/documents/archive-extract -- Extract an archive
     *
     * @param-field file (required) file
     * @param-field include array
     * @param-field exclude array
     * @param-field max_files integer min 1 max 1000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.archive-extract')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function archiveExtract(array $params = [], array $options = [])
    {
        return $this->client->call('documents.archive-extract', $params, $options);
    }

    /**
     * POST /v1/documents/archive-inspect -- Inspect an archive
     *
     * @param-field file (required) file
     * @param-field limit integer min 1 max 5000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.archive-inspect')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function archiveInspect(array $params = [], array $options = [])
    {
        return $this->client->call('documents.archive-inspect', $params, $options);
    }

    /**
     * POST /v1/documents/archive-protect -- Password ZIP
     *
     * @param-field files (required) file
     * @param-field password (required) string
     * @param-field encryption string one of aes256|aes192|aes128|zipcrypto
     * @param-field compression string one of deflate|store
     * @param-field level integer min 1 max 9
     * @param-field names array
     * @param-field folder string
     * @param-field sort boolean
     * @param-field comment string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.archive-protect')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function archiveProtect(array $params = [], array $options = [])
    {
        return $this->client->call('documents.archive-protect', $params, $options);
    }

    /**
     * POST /v1/documents/checksum -- Checksum
     *
     * @param-field files (required) file
     * @param-field algorithms array
     * @param-field encoding string one of hex|base64|base64url
     * @param-field uppercase boolean
     * @param-field expected string
     * @param-field expected_algorithm string
     * @param-field include_size boolean
     * @param-field manifest string one of none|gnu|bsd|json
     * @param-field manifest_algorithm string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.checksum')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function checksum(array $params = [], array $options = [])
    {
        return $this->client->call('documents.checksum', $params, $options);
    }

    /**
     * POST /v1/documents/citations -- Citation generator
     *
     * @param-field file file
     * @param-field sources array
     * @param-field style string one of apa|mla|chicago|harvard|ieee|vancouver
     * @param-field output string one of text|html|markdown|bibtex|ris|csl-json
     * @param-field sort string one of alphabetical|given
     * @param-field import_format string one of auto|json|bibtex|ris|csl-json
     * @param-field in_text boolean
     * @param-field numbered boolean
     * @param-field max_authors integer min 1 max 100
     * @param-field doi_as_url boolean
     * @param-field include_access_date boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.citations')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function citations(array $params = [], array $options = [])
    {
        return $this->client->call('documents.citations', $params, $options);
    }

    /**
     * POST /v1/documents/clean-html -- Clean HTML
     *
     * @param-field file file
     * @param-field html string
     * @param-field mode string one of sanitize|article|text|markdown
     * @param-field allow_tags array
     * @param-field remove_tags array
     * @param-field unwrap_tags array
     * @param-field allow_attributes array
     * @param-field strip_styles boolean
     * @param-field strip_classes boolean
     * @param-field strip_ids boolean
     * @param-field strip_empty boolean
     * @param-field links string one of keep|nofollow|text|remove
     * @param-field target_blank boolean
     * @param-field images string one of keep|alt|remove
     * @param-field base_address string
     * @param-field collapse_whitespace boolean
     * @param-field minify boolean
     * @param-field max_length integer min 20 max 1000000
     * @param-field text_links boolean
     * @param-field width integer min 0 max 500
     * @param-field heading_style string one of atx|setext
     * @param-field bullet string one of -|*|+
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.clean-html')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function cleanHtml(array $params = [], array $options = [])
    {
        return $this->client->call('documents.clean-html', $params, $options);
    }

    /**
     * POST /v1/documents/clean-review -- Accept changes / remove comments
     *
     * @param-field file (required) file
     * @param-field changes string one of accept|reject|keep
     * @param-field remove_comments boolean
     * @param-field remove_hidden_text boolean
     * @param-field remove_metadata boolean
     * @param-field anonymize_authors boolean
     * @param-field remove_rsids boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.clean-review')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function cleanReview(array $params = [], array $options = [])
    {
        return $this->client->call('documents.clean-review', $params, $options);
    }

    /**
     * POST /v1/documents/comic -- Comic / photo book
     *
     * @param-field files (required) file
     * @param-field layout string one of grid|comic|single
     * @param-field columns integer min 1 max 6
     * @param-field rows integer min 1 max 6
     * @param-field panels_per_page integer min 1 max 6
     * @param-field page_size string one of a4|a5|letter|square
     * @param-field orientation string one of portrait|landscape
     * @param-field margin number min 0 max 40
     * @param-field gap number min 0 max 20
     * @param-field border_width number min 0 max 5
     * @param-field border_color string
     * @param-field corner_radius number min 0 max 20
     * @param-field background string
     * @param-field fit string one of cover|contain
     * @param-field captions array
     * @param-field caption_position string one of below|overlay
     * @param-field caption_size number min 6 max 36
     * @param-field caption_color string
     * @param-field caption_background string
     * @param-field bubbles array
     * @param-field bubble_size number min 6 max 40
     * @param-field title string
     * @param-field subtitle string
     * @param-field page_numbers boolean
     * @param-field dpi integer min 100 max 300
     * @param-field font string one of sans|serif|mono
     * @param-field output string one of pdf|zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.comic')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function comic(array $params = [], array $options = [])
    {
        return $this->client->call('documents.comic', $params, $options);
    }

    /**
     * POST /v1/documents/compare -- Compare documents
     *
     * @param-field file (required) file
     * @param-field other (required) file
     * @param-field level string one of word|paragraph
     * @param-field ignore_case boolean
     * @param-field ignore_whitespace boolean
     * @param-field report boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field file_url string
     * @param-field other_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.compare')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function compare(array $params = [], array $options = [])
    {
        return $this->client->call('documents.compare', $params, $options);
    }

    /**
     * POST /v1/documents/compress -- Compress Office file
     *
     * @param-field file (required) file
     * @param-field image_quality integer min 20 max 95
     * @param-field max_dimension integer min 200 max 10000
     * @param-field png_palette boolean
     * @param-field min_image_bytes integer min 0 max 50000000
     * @param-field remove_thumbnails boolean
     * @param-field remove_printer_settings boolean
     * @param-field remove_metadata boolean
     * @param-field zip_level integer min 1 max 9
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.compress')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function compress(array $params = [], array $options = [])
    {
        return $this->client->call('documents.compress', $params, $options);
    }

    /**
     * POST /v1/documents/convert -- Convert between PDF and Office/ODF/RTF/EPUB/HTML/TXT/Markdown
     *
     * @param-field file (required) file
     * @param-field to (required) string one of jpeg|png|svg|pdf|pdfa|docx|xlsx|pptx|odt|ods|odp|rtf|epub|txt|md|html|doc|xls|ppt|pps|ppsx|csv
     * @param-field pdfaLevel string one of 1b|2b|3b
     * @param-field optimize boolean
     * @param-field password string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.convert')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function convert(array $params = [], array $options = [])
    {
        return $this->client->call('documents.convert', $params, $options);
    }

    /**
     * POST /v1/documents/ebook -- Make an e-book
     *
     * @param-field files file
     * @param-field cover file
     * @param-field content string
     * @param-field title string
     * @param-field author string
     * @param-field language string
     * @param-field identifier string
     * @param-field publisher string
     * @param-field description string
     * @param-field date string
     * @param-field rights string
     * @param-field subjects array
     * @param-field series string
     * @param-field series_index number min 0 max 9999
     * @param-field format string one of auto|markdown|html|text
     * @param-field split_on string one of h1|h2|h3|file|none
     * @param-field toc_depth integer min 1 max 6
     * @param-field toc_page boolean
     * @param-field title_page boolean
     * @param-field cover_title boolean
     * @param-field numbering boolean
     * @param-field font string one of serif|sans|mono
     * @param-field font_size number min 70 max 160
     * @param-field line_height number min 1.1 max 2.4
     * @param-field justify boolean
     * @param-field page_progression string one of auto|ltr|rtl
     * @param-field css string
     * @param-field smart_quotes boolean
     * @param-field breaks boolean
     * @param-field drop_images boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.ebook')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function ebook(array $params = [], array $options = [])
    {
        return $this->client->call('documents.ebook', $params, $options);
    }

    /**
     * POST /v1/documents/einvoice-create -- Create e-invoice
     *
     * @param-field invoice (required) object
     * @param-field syntax string one of ubl|cii
     * @param-field profile string one of en16931|peppol|xrechnung|facturx-minimum|facturx-basicwl|facturx-basic|facturx-en16931
     * @param-field type string one of invoice|credit_note|corrected|prepayment|debit_note|self_billed
     * @param-field output string one of xml|pdf
     * @param-field pretty boolean
     * @param-field validate boolean
     * @param-field template string one of classic|modern|minimal|bold
     * @param-field direction string one of ltr|rtl
     * @param-field paper string one of a4|letter
     * @param-field locale string
     * @param-field accent string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.einvoice-create')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function einvoiceCreate(array $params = [], array $options = [])
    {
        return $this->client->call('documents.einvoice-create', $params, $options);
    }

    /**
     * POST /v1/documents/einvoice-read -- Read e-invoice
     *
     * @param-field file (required) file
     * @param-field attachment string
     * @param-field lines boolean
     * @param-field extract_xml boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.einvoice-read')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function einvoiceRead(array $params = [], array $options = [])
    {
        return $this->client->call('documents.einvoice-read', $params, $options);
    }

    /**
     * POST /v1/documents/einvoice-validate -- Validate e-invoice
     *
     * @param-field file (required) file
     * @param-field attachment string
     * @param-field rules string one of en16931|peppol|xrechnung|basic
     * @param-field strict boolean
     * @param-field tolerance number min 0 max 1
     * @param-field check_iban boolean
     * @param-field check_vat boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.einvoice-validate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function einvoiceValidate(array $params = [], array $options = [])
    {
        return $this->client->call('documents.einvoice-validate', $params, $options);
    }

    /**
     * POST /v1/documents/email -- E-mail to JSON
     *
     * @param-field file (required) file
     * @param-field include_text boolean
     * @param-field include_html boolean
     * @param-field links boolean
     * @param-field headers boolean
     * @param-field max_text_chars integer min 0 max 5000000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.email')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function email(array $params = [], array $options = [])
    {
        return $this->client->call('documents.email', $params, $options);
    }

    /**
     * POST /v1/documents/email-html -- E-mail HTML builder
     *
     * @param-field blocks (required) array
     * @param-field title string
     * @param-field preheader string
     * @param-field width integer min 320 max 800
     * @param-field background string
     * @param-field content_background string
     * @param-field text_color string
     * @param-field link_color string
     * @param-field accent string
     * @param-field font string one of sans|serif|system|mono
     * @param-field font_size integer min 12 max 22
     * @param-field line_height number min 1.1 max 2.2
     * @param-field padding integer min 8 max 64
     * @param-field radius integer min 0 max 32
     * @param-field border boolean
     * @param-field language string
     * @param-field dir string one of auto|ltr|rtl
     * @param-field dark_mode boolean
     * @param-field outlook boolean
     * @param-field logo_url string
     * @param-field logo_width integer min 20 max 400
     * @param-field logo_alt string
     * @param-field unsubscribe_url string
     * @param-field unsubscribe_text string
     * @param-field address string
     * @param-field view_in_browser_url string
     * @param-field view_in_browser_text string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.email-html')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function emailHtml(array $params = [], array $options = [])
    {
        return $this->client->call('documents.email-html', $params, $options);
    }

    /**
     * POST /v1/documents/encode -- Encode / decode
     *
     * @param-field file file
     * @param-field text string
     * @param-field scheme string one of base64|base64url|hex|url|html|punycode|quoted-printable|binary|ascii85|rot13|unicode|morse|jwt
     * @param-field action string one of encode|decode
     * @param-field charset string one of utf-8|utf-16le|utf-16be|latin1|ascii|windows-1252|windows-1251|iso-8859-2|iso-8859-15|shift_jis|gbk|big5|euc-kr
     * @param-field url_mode string one of component|uri|form
     * @param-field line_length integer min 0 max 1000
     * @param-field separator string
     * @param-field uppercase boolean
     * @param-field padding boolean
     * @param-field all_characters boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.encode')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function encode(array $params = [], array $options = [])
    {
        return $this->client->call('documents.encode', $params, $options);
    }

    /**
     * POST /v1/documents/encoding -- Fix text encoding
     *
     * @param-field file (required) file
     * @param-field from string
     * @param-field to string
     * @param-field bom boolean
     * @param-field strip_bom boolean
     * @param-field newline string one of keep|lf|crlf|cr
     * @param-field normalize string one of none|NFC|NFD|NFKC|NFKD
     * @param-field fix_mojibake boolean
     * @param-field strip_control boolean
     * @param-field on_invalid string one of replace|skip|error
     * @param-field extension string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.encoding')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function encoding(array $params = [], array $options = [])
    {
        return $this->client->call('documents.encoding', $params, $options);
    }

    /**
     * POST /v1/documents/feed -- Read a feed or sitemap
     *
     * @param-field url string
     * @param-field xml string
     * @param-field kind string one of auto|rss|atom|json|sitemap
     * @param-field base_url string
     * @param-field since string
     * @param-field before string
     * @param-field contains string
     * @param-field sort string one of source|newest|oldest
     * @param-field limit integer min 1 max 50000
     * @param-field unique boolean
     * @param-field summary_length integer min 0 max 20000
     * @param-field strip_html boolean
     * @param-field include_content boolean
     * @param-field output string one of json|csv
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.feed')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function feed(array $params = [], array $options = [])
    {
        return $this->client->call('documents.feed', $params, $options);
    }

    /**
     * POST /v1/documents/file-type -- Detect file type
     *
     * @param-field files (required) file
     * @param-field expect array
     * @param-field deep boolean
     * @param-field max_entries integer min 0 max 500
     * @param-field hash boolean
     * @param-field signature boolean
     * @param-field text_sample boolean
     * @param-field strict boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.file-type')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function fileType(array $params = [], array $options = [])
    {
        return $this->client->call('documents.file-type', $params, $options);
    }

    /**
     * POST /v1/documents/font -- Font convert
     *
     * @param-field file (required) file
     * @param-field to string one of woff2|woff|sfnt|info
     * @param-field info boolean
     * @param-field compression_level integer min 0 max 11
     * @param-field index integer min 0 max 255
     * @param-field metadata string
     * @param-field drop_tables string
     * @param-field strip_names boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.font')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function font(array $params = [], array $options = [])
    {
        return $this->client->call('documents.font', $params, $options);
    }

    /**
     * POST /v1/documents/format-code -- Format and minify code
     *
     * @param-field file file
     * @param-field text string
     * @param-field action string one of beautify|minify
     * @param-field language string one of json|css|html|xml|sql|javascript
     * @param-field indent integer min 0 max 8
     * @param-field use_tabs boolean
     * @param-field keep_comments boolean
     * @param-field sort_keys boolean
     * @param-field restructure boolean
     * @param-field format_inline boolean
     * @param-field keyword_case string one of upper|lower|keep
     * @param-field final_newline boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.format-code')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function formatCode(array $params = [], array $options = [])
    {
        return $this->client->call('documents.format-code', $params, $options);
    }

    /**
     * POST /v1/documents/from-scan -- Scan to Word
     *
     * @param-field files (required) file
     * @param-field to string one of docx|odt|pdf|html|md|txt
     * @param-field languages string
     * @param-field title string
     * @param-field join_lines boolean
     * @param-field dehyphenate boolean
     * @param-field page_breaks boolean
     * @param-field font string one of serif|sans|mono
     * @param-field font_size number min 6 max 40
     * @param-field min_confidence number min 0 max 100
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field clean boolean
     * @param-field psm integer min 1 max 13
     * @param-field dpi integer min 150 max 400
     * @param-field pages string
     * @param-field force boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.from-scan')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function fromScan(array $params = [], array $options = [])
    {
        return $this->client->call('documents.from-scan', $params, $options);
    }

    /**
     * POST /v1/documents/invoice -- Invoice and receipt maker
     *
     * @param-field invoice (required) object
     * @param-field type string one of invoice|receipt|credit_note|quote
     * @param-field format string one of pdf|html
     * @param-field template string one of classic|modern|minimal
     * @param-field accent string
     * @param-field locale string
     * @param-field direction string one of ltr|rtl
     * @param-field paper string one of a4|letter
     * @param-field labels object
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.invoice')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function invoice(array $params = [], array $options = [])
    {
        return $this->client->call('documents.invoice', $params, $options);
    }

    /**
     * POST /v1/documents/link-preview -- Link preview
     *
     * @param-field url string
     * @param-field html string
     * @param-field base_url string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.link-preview')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function linkPreview(array $params = [], array $options = [])
    {
        return $this->client->call('documents.link-preview', $params, $options);
    }

    /**
     * POST /v1/documents/mail-merge -- Fill a DOCX / ODT template with data (mail merge)
     *
     * @param-field file file
     * @param-field templateId string
     * @param-field data_file file
     * @param-field records array
     * @param-field data object
     * @param-field to string one of docx|odt|pdf
     * @param-field strict boolean
     * @param-field password string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.mail-merge')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function mailMerge(array $params = [], array $options = [])
    {
        return $this->client->call('documents.mail-merge', $params, $options);
    }

    /**
     * POST /v1/documents/media -- Extract media
     *
     * @param-field file (required) file
     * @param-field operation string one of list|extract
     * @param-field kind string one of all|image|audio|video
     * @param-field formats array
     * @param-field min_bytes integer min 0 max 1000000000
     * @param-field unique boolean
     * @param-field names string one of original|numbered|by-part
     * @param-field details boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.media')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function media(array $params = [], array $options = [])
    {
        return $this->client->call('documents.media', $params, $options);
    }

    /**
     * POST /v1/documents/merge -- Merge documents
     *
     * @param-field files (required) file
     * @param-field bookmarks boolean
     * @param-field titles array
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.merge')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function merge(array $params = [], array $options = [])
    {
        return $this->client->call('documents.merge', $params, $options);
    }

    /**
     * POST /v1/documents/metadata -- Read, edit or remove the metadata of Word, Excel, PowerPoint and OpenDocument files
     *
     * @param-field file (required) file
     * @param-field mode string one of read|merge|replace|strip|keep
     * @param-field clean string one of all|location|personal
     * @param-field remove array
     * @param-field remove_groups array
     * @param-field set object
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.metadata')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function metadata(array $params = [], array $options = [])
    {
        return $this->client->call('documents.metadata', $params, $options);
    }

    /**
     * POST /v1/documents/outline -- Speaker notes and outline
     *
     * @param-field file (required) file
     * @param-field output string one of json|markdown|text
     * @param-field max_level integer min 1 max 9
     * @param-field numbering boolean
     * @param-field word_counts boolean
     * @param-field notes boolean
     * @param-field slide_text boolean
     * @param-field include_hidden boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.outline')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function outline(array $params = [], array $options = [])
    {
        return $this->client->call('documents.outline', $params, $options);
    }

    /**
     * POST /v1/documents/preview -- Page thumbnails of a document
     *
     * @param-field file (required) file
     * @param-field password string
     * @param-field pages string
     * @param-field width integer min 1
     * @param-field format string one of png|jpeg|webp
     * @param-field dpi integer min 1
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.preview')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function preview(array $params = [], array $options = [])
    {
        return $this->client->call('documents.preview', $params, $options);
    }

    /**
     * POST /v1/documents/protect -- Protect / unprotect Office file
     *
     * @param-field file (required) file
     * @param-field operation string one of status|encrypt|decrypt|restrict|unrestrict
     * @param-field password string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.protect')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function protect(array $params = [], array $options = [])
    {
        return $this->client->call('documents.protect', $params, $options);
    }

    /**
     * POST /v1/documents/replace-text -- Find and replace in Office file
     *
     * @param-field file (required) file
     * @param-field find string
     * @param-field replace string
     * @param-field rules array
     * @param-field case_sensitive boolean
     * @param-field whole_word boolean
     * @param-field headers_footers boolean
     * @param-field footnotes boolean
     * @param-field notes boolean
     * @param-field max_replacements integer min 1 max 100000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.replace-text')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function replaceText(array $params = [], array $options = [])
    {
        return $this->client->call('documents.replace-text', $params, $options);
    }

    /**
     * POST /v1/documents/scrape -- Scrape with selectors
     *
     * @param-field url string
     * @param-field html string
     * @param-field base_url string
     * @param-field selector string
     * @param-field extract string one of text|html|outer_html|attribute
     * @param-field attribute string
     * @param-field fields object
     * @param-field item_selector string
     * @param-field remove array
     * @param-field absolute_urls boolean
     * @param-field collapse_whitespace boolean
     * @param-field unique boolean
     * @param-field skip_empty boolean
     * @param-field limit integer min 1 max 5000
     * @param-field output string one of json|csv|text
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.scrape')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function scrape(array $params = [], array $options = [])
    {
        return $this->client->call('documents.scrape', $params, $options);
    }

    /**
     * POST /v1/documents/slides -- Markdown to slides
     *
     * @param-field markdown (required) string
     * @param-field format string one of pdf|html
     * @param-field theme string one of light|dark|ocean|sunset|paper
     * @param-field size string one of 16:9|4:3
     * @param-field split string one of auto|rule|headings
     * @param-field title string
     * @param-field slide_numbers boolean
     * @param-field font_size number min 14 max 60
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.slides')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function slides(array $params = [], array $options = [])
    {
        return $this->client->call('documents.slides', $params, $options);
    }

    /**
     * POST /v1/documents/subtitles -- Subtitle convert
     *
     * @param-field file (required) file
     * @param-field to string one of srt|vtt|ass|sbv|lrc|txt|json
     * @param-field from string one of auto|srt|vtt|ass|sbv|lrc
     * @param-field encoding string
     * @param-field shift_ms integer min -86400000 max 86400000
     * @param-field speed number min 0.25 max 4
     * @param-field from_fps number min 1 max 240
     * @param-field to_fps number min 1 max 240
     * @param-field strip_formatting boolean
     * @param-field drop_empty boolean
     * @param-field min_gap_ms integer min 0 max 5000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.subtitles')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function subtitles(array $params = [], array $options = [])
    {
        return $this->client->call('documents.subtitles', $params, $options);
    }

    /**
     * POST /v1/documents/template -- Fill an Excel or PowerPoint template
     *
     * @param-field file (required) file
     * @param-field data (required) object
     * @param-field missing string one of keep|blank|error
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.template')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function template(array $params = [], array $options = [])
    {
        return $this->client->call('documents.template', $params, $options);
    }

    /**
     * POST /v1/documents/text -- Extract the text of a document
     *
     * @param-field file (required) file
     * @param-field password string
     * @param-field format string one of txt|md|json
     * @param-field output string one of inline|url
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.text')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function text(array $params = [], array $options = [])
    {
        return $this->client->call('documents.text', $params, $options);
    }

    /**
     * POST /v1/documents/text-diff -- Compare text
     *
     * @param-field file file
     * @param-field other file
     * @param-field a string
     * @param-field b string
     * @param-field mode string one of line|word|char|sentence
     * @param-field ignore_case boolean
     * @param-field ignore_whitespace boolean
     * @param-field ignore_blank_lines boolean
     * @param-field trim_trailing boolean
     * @param-field context integer min 0 max 100
     * @param-field unified boolean
     * @param-field label_a string
     * @param-field label_b string
     * @param-field max_changes integer min 1 max 2000
     * @param-field report boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.text-diff')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function textDiff(array $params = [], array $options = [])
    {
        return $this->client->call('documents.text-diff', $params, $options);
    }

    /**
     * POST /v1/documents/web-to-markdown -- Web page to Markdown
     *
     * @param-field url string
     * @param-field html string
     * @param-field main_only boolean
     * @param-field selector string
     * @param-field include_links boolean
     * @param-field include_images boolean
     * @param-field front_matter boolean
     * @param-field base_url string
     * @param-field max_chars integer min 0 max 2000000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.web-to-markdown')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function webToMarkdown(array $params = [], array $options = [])
    {
        return $this->client->call('documents.web-to-markdown', $params, $options);
    }

    /**
     * POST /v1/documents/word-count -- Word counter and readability
     *
     * @param-field file file
     * @param-field text string
     * @param-field language string one of en|de|es|fr
     * @param-field reading_wpm integer min 50 max 1000
     * @param-field speaking_wpm integer min 50 max 400
     * @param-field readability boolean
     * @param-field top integer min 0 max 100
     * @param-field min_word_length integer min 1 max 20
     * @param-field phrase_length integer min 1 max 3
     * @param-field ignore_common_words boolean
     * @param-field case_sensitive boolean
     * @param-field include_numbers boolean
     * @param-field strip_markup boolean
     * @param-field longest_sentences integer min 0 max 20
     * @param-field long_sentence_words integer min 10 max 100
     * @param-field min_words integer min 0 max 100000000
     * @param-field max_words integer min 0 max 100000000
     * @param-field max_characters integer min 0 max 1000000000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('documents.word-count')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function wordCount(array $params = [], array $options = [])
    {
        return $this->client->call('documents.word-count', $params, $options);
    }

}

/** email */
final class ApiEmail
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/email/preferences -- Which emails you receive
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('email.preferences')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function getPreferences(array $params = [], array $options = [])
    {
        return $this->client->call('email.preferences', $params, $options);
    }

    /**
     * PUT /v1/email/preferences -- Switch your emails on or off
     *
     * @param-field news boolean
     * @param-field items object
     * @param array $params Request parameters keyed by wire name (see $client->schema('email.preferences.put')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function updatePreferences(array $params = [], array $options = [])
    {
        return $this->client->call('email.preferences.put', $params, $options);
    }

}

/** files */
final class ApiFiles
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * DELETE /v1/files/{id} -- Delete one of the customer's processed files
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('files.{id}.delete')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function delete(array $params = [], array $options = [])
    {
        return $this->client->call('files.{id}.delete', $params, $options);
    }

    /**
     * POST /v1/files/fetch-url -- Fetch a public web address and return the file
     *
     * @param-field url (required) string
     * @param-field operation (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('files.fetch-url')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function fetchUrl(array $params = [], array $options = [])
    {
        return $this->client->call('files.fetch-url', $params, $options);
    }

    /**
     * GET /v1/files/{id} -- One of the customer's processed files
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('files.{id}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('files.{id}', $params, $options);
    }

    /**
     * GET /v1/files -- The authenticated customer's processed-file history. Advanced server-side filtering + pagination added in the Dashboard History pass (2026-09-28).
     *
     * @param-field page integer min 1
     * @param-field limit integer min 1 max 200
     * @param-field status string one of available|expired|all
     * @param-field category string one of image|pdf|render|other
     * @param-field operation string
     * @param-field app string
     * @param-field from string
     * @param-field to string
     * @param-field search string
     * @param-field sort string one of created_at_desc|created_at_asc|size_desc|size_asc
     * @param-field job_id integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('files')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('files', $params, $options);
    }

}

/** formats */
final class ApiFormats
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/formats -- The file formats the API reads and writes, and which endpoint takes each
     *
     * @param-field family string one of image|document|data
     * @param-field direction string one of input|output
     * @param-field endpoint string
     * @param-field status string one of supported|planned|all
     * @param array $params Request parameters keyed by wire name (see $client->schema('formats')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('formats', $params, $options);
    }

}

/** images */
final class ApiImages
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/images/animate -- Build an animated GIF from still frames
     *
     * @param-field images (required) file
     * @param-field delayMs integer min 10 max 60000
     * @param-field loopCount integer min 0
     * @param-field format string one of gif
     * @param-field colorDepth integer min 2 max 8
     * @param-field frameOrder array
     * @param-field keepEveryNthFrame integer min 1
     * @param-field reverse boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.animate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function animate(array $params = [], array $options = [])
    {
        return $this->client->call('images.animate', $params, $options);
    }

    /**
     * POST /v1/images/auto-optimize -- Automatically select the best format/quality
     *
     * @param-field images (required) file
     * @param-field maxSizeKB integer min 1
     * @param-field colorSpace string one of srgb|grayscale|cmyk
     * @param-field keepMetadata boolean
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.auto-optimize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function autoOptimize(array $params = [], array $options = [])
    {
        return $this->client->call('images.auto-optimize', $params, $options);
    }

    /**
     * POST /v1/images/avatar -- Avatar maker
     *
     * @param-field name string
     * @param-field seed string
     * @param-field style string one of initials|identicon|gradient|pixel
     * @param-field shape string one of square|rounded|circle
     * @param-field size integer min 16 max 2048
     * @param-field file_type string one of png|jpeg|webp|avif|svg
     * @param-field background string
     * @param-field background2 string
     * @param-field color string
     * @param-field initials integer min 1 max 3
     * @param-field uppercase boolean
     * @param-field bold boolean
     * @param-field grid integer min 3 max 9
     * @param-field border number min 0 max 40
     * @param-field border_color string
     * @param-field quality integer min 1 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.avatar')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function avatar(array $params = [], array $options = [])
    {
        return $this->client->call('images.avatar', $params, $options);
    }

    /**
     * POST /v1/images/barcode -- Generate a barcode
     *
     * @param-field symbology (required) string one of code128|code39|ean13|ean8|upca|itf|codabar|datamatrix|pdf417|aztec|qrcode
     * @param-field text (required) string
     * @param-field file_type string one of png|svg|pdf
     * @param-field color string
     * @param-field background string
     * @param-field scale integer min 1 max 10
     * @param-field height integer min 3 max 200
     * @param-field include_text boolean
     * @param-field padding integer min 0 max 100
     * @param-field rotate string one of N|R|L|I
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.barcode')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function barcode(array $params = [], array $options = [])
    {
        return $this->client->call('images.barcode', $params, $options);
    }

    /**
     * POST /v1/images/beautify -- Screenshot beautifier
     *
     * @param-field images (required) file
     * @param-field canvas string
     * @param-field gradient_angle number min 0 max 360
     * @param-field padding integer min 0 max 400
     * @param-field radius integer min 0 max 200
     * @param-field shadow number min 0 max 100
     * @param-field frame string one of none|macos|windows|browser
     * @param-field theme string one of light|dark
     * @param-field title string
     * @param-field aspect string
     * @param-field max_width integer min 200 max 4000
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.beautify')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function beautify(array $params = [], array $options = [])
    {
        return $this->client->call('images.beautify', $params, $options);
    }

    /**
     * POST /v1/images/blur-background -- Blur background
     *
     * @param-field images (required) file
     * @param-field focus string one of auto|ellipse|rectangle|band-horizontal|band-vertical
     * @param-field strength number min 1 max 100
     * @param-field center_x number min 0 max 100
     * @param-field center_y number min 0 max 100
     * @param-field focus_width number min 5 max 100
     * @param-field focus_height number min 5 max 100
     * @param-field feather number min 0 max 100
     * @param-field tolerance number min 0 max 100
     * @param-field invert boolean
     * @param-field darken number min 0 max 1
     * @param-field desaturate number min 0 max 1
     * @param-field vignette number min 0 max 1
     * @param-field show_mask boolean
     * @param-field max_width integer min 100 max 6000
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.blur-background')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function blurBackground(array $params = [], array $options = [])
    {
        return $this->client->call('images.blur-background', $params, $options);
    }

    /**
     * POST /v1/images/blur-regions -- Blur regions
     *
     * @param-field images (required) file
     * @param-field regions (required) array
     * @param-field unit string one of px|percent
     * @param-field mode string one of blur|pixelate|cover
     * @param-field strength number min 1 max 100
     * @param-field fill string
     * @param-field padding number min 0 max 200
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.blur-regions')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function blurRegions(array $params = [], array $options = [])
    {
        return $this->client->call('images.blur-regions', $params, $options);
    }

    /**
     * POST /v1/images/checkboxes -- Read checkboxes
     *
     * @param-field images (required) file
     * @param-field min_size integer min 6 max 400
     * @param-field max_size integer min 8 max 800
     * @param-field threshold integer min 1 max 254
     * @param-field fill_threshold number min 0.01 max 0.95
     * @param-field aspect_tolerance number min 0.02 max 0.6
     * @param-field inset number min 0.05 max 0.4
     * @param-field annotate boolean
     * @param-field include_unchecked boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.checkboxes')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function checkboxes(array $params = [], array $options = [])
    {
        return $this->client->call('images.checkboxes', $params, $options);
    }

    /**
     * POST /v1/images/codes-bulk -- Bulk codes from a sheet
     *
     * @param-field data_file (required) file
     * @param-field column string
     * @param-field name_column string
     * @param-field prefix string
     * @param-field text_prefix string
     * @param-field symbology string
     * @param-field file_type string one of png|svg|pdf
     * @param-field size integer min 50 max 4000
     * @param-field margin integer min 0 max 20
     * @param-field error_correction string one of L|M|Q|H
     * @param-field color string
     * @param-field background string
     * @param-field include_text boolean
     * @param-field height number min 3 max 60
     * @param-field scale integer min 1 max 10
     * @param-field skip_empty boolean
     * @param-field dedupe boolean
     * @param-field manifest boolean
     * @param-field max integer min 1 max 1000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.codes-bulk')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function codesBulk(array $params = [], array $options = [])
    {
        return $this->client->call('images.codes-bulk', $params, $options);
    }

    /**
     * POST /v1/images/collage -- Collage maker
     *
     * @param-field images (required) file
     * @param-field layout string one of grid|row|column|masonry|mosaic|polaroid
     * @param-field columns integer min 1 max 12
     * @param-field width integer min 200 max 8000
     * @param-field height integer min 200 max 8000
     * @param-field cell_ratio number min 0.2 max 5
     * @param-field row_height integer min 50 max 2000
     * @param-field spacing number min 0 max 100
     * @param-field margin number min 0 max 200
     * @param-field fit string one of cover|contain
     * @param-field border number min 0 max 60
     * @param-field border_color string
     * @param-field radius number min 0 max 200
     * @param-field canvas_color string
     * @param-field shadow boolean
     * @param-field shuffle boolean
     * @param-field seed integer min 0 max 2147483647
     * @param-field tilt number min 0 max 45
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.collage')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function collage(array $params = [], array $options = [])
    {
        return $this->client->call('images.collage', $params, $options);
    }

    /**
     * POST /v1/images/color-blindness -- Color blindness preview
     *
     * @param-field images (required) file
     * @param-field type string one of protanopia|deuteranopia|tritanopia|achromatopsia
     * @param-field severity number min 0.1 max 1
     * @param-field layout string one of single|side-by-side|all
     * @param-field labels boolean
     * @param-field max_width integer min 100 max 4000
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.color-blindness')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function colorBlindness(array $params = [], array $options = [])
    {
        return $this->client->call('images.color-blindness', $params, $options);
    }

    /**
     * POST /v1/images/compare -- Compare two images
     *
     * @param-field imageA (required) file
     * @param-field imageB (required) file
     * @param-field metrics string
     * @param-field threshold number min 0 max 1
     * @param-field include_aa boolean
     * @param-field alpha number min 0 max 1
     * @param-field diff_color string
     * @param-field max_diff_ratio number min 0 max 1
     * @param-field resize_to string one of a|b|none
     * @param-field region object
     * @param-field grid string
     * @param-field diff_image boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field imageA_url string
     * @param-field imageB_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.compare')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function compare(array $params = [], array $options = [])
    {
        return $this->client->call('images.compare', $params, $options);
    }

    /**
     * POST /v1/images/composite -- Composite multiple image/text/color layers onto a base image
     *
     * @param-field images (required) file
     * @param-field layers (required) array
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.composite')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function composite(array $params = [], array $options = [])
    {
        return $this->client->call('images.composite', $params, $options);
    }

    /**
     * POST /v1/images/contact-sheet -- Build a photography-style contact sheet of thumbnails
     *
     * @param-field images (required) file
     * @param-field cols integer min 1
     * @param-field thumbSize integer min 1
     * @param-field spacing integer min 0 max 500
     * @param-field background string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field labels string one of none|filename|index
     * @param-field labelFontFamily string
     * @param-field labelFontSize integer min 6 max 100
     * @param-field labelColor string
     * @param-field padding integer min 0 max 500
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.contact-sheet')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contactSheet(array $params = [], array $options = [])
    {
        return $this->client->call('images.contact-sheet', $params, $options);
    }

    /**
     * POST /v1/images/convert -- Convert an image to another format
     *
     * @param-field images (required) file
     * @param-field output_format (required) string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field page integer min 1
     * @param-field pages string
     * @param-field animated boolean
     * @param-field ico_sizes string
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.convert')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function convert(array $params = [], array $options = [])
    {
        return $this->client->call('images.convert', $params, $options);
    }

    /**
     * POST /v1/images/credentials -- Content Credentials
     *
     * @param-field images (required) file
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.credentials')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function credentials(array $params = [], array $options = [])
    {
        return $this->client->call('images.credentials', $params, $options);
    }

    /**
     * POST /v1/images/crop-photos -- Crop photos from a scan
     *
     * @param-field images (required) file
     * @param-field min_area number min 0.1 max 60
     * @param-field tolerance number min 2 max 200
     * @param-field background string
     * @param-field deskew boolean
     * @param-field max_photos integer min 1 max 100
     * @param-field edge_trim integer min 0 max 100
     * @param-field close integer min 0 max 30
     * @param-field order string one of reading|size
     * @param-field padding integer min 0 max 200
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.crop-photos')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function cropPhotos(array $params = [], array $options = [])
    {
        return $this->client->call('images.crop-photos', $params, $options);
    }

    /**
     * POST /v1/images/decode-codes -- Read QR codes and barcodes from images
     *
     * @param-field images (required) file
     * @param-field formats array
     * @param-field try_harder boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.decode-codes')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function decodeCodes(array $params = [], array $options = [])
    {
        return $this->client->call('images.decode-codes', $params, $options);
    }

    /**
     * POST /v1/images/edit-animation -- Edit animation
     *
     * @param-field images (required) file
     * @param-field trim_from integer min 1 max 100000
     * @param-field trim_to integer min 1 max 100000
     * @param-field every integer min 1 max 50
     * @param-field reverse boolean
     * @param-field boomerang boolean
     * @param-field speed number min 0.1 max 10
     * @param-field delay integer min 20 max 10000
     * @param-field loop integer min 0 max 65535
     * @param-field width integer min 8 max 4000
     * @param-field height integer min 8 max 4000
     * @param-field flip string one of none|horizontal|vertical|both
     * @param-field rotate integer min 0 max 270
     * @param-field format string one of gif|webp|apng
     * @param-field quality integer min 1 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.edit-animation')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function editAnimation(array $params = [], array $options = [])
    {
        return $this->client->call('images.edit-animation', $params, $options);
    }

    /**
     * POST /v1/images/favicon -- Generate a favicon and app-icon pack
     *
     * @param-field images (required) file
     * @param-field include string
     * @param-field sizes string
     * @param-field background string
     * @param-field padding integer min 0 max 40
     * @param-field app_name string
     * @param-field short_name string
     * @param-field theme_color string
     * @param-field background_color string
     * @param-field start_url string
     * @param-field display string one of standalone|minimal-ui|fullscreen|browser
     * @param-field path_prefix string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.favicon')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function favicon(array $params = [], array $options = [])
    {
        return $this->client->call('images.favicon', $params, $options);
    }

    /**
     * POST /v1/images/filters -- Artistic filters
     *
     * @param-field images (required) file
     * @param-field filter (required) string one of sepia|vintage|duotone|posterize|pixelate|halftone|sketch|vignette|grain
     * @param-field intensity number min 0 max 100
     * @param-field fade number min 0 max 100
     * @param-field shadow_color string
     * @param-field highlight_color string
     * @param-field levels integer min 2 max 16
     * @param-field size integer min 2 max 200
     * @param-field dot_color string
     * @param-field paper string
     * @param-field detail number min 1 max 10
     * @param-field radius number min 10 max 100
     * @param-field darkness number min 0 max 100
     * @param-field amount number min 0 max 100
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.filters')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function filters(array $params = [], array $options = [])
    {
        return $this->client->call('images.filters', $params, $options);
    }

    /**
     * POST /v1/images/find-duplicates -- Find duplicates
     *
     * @param-field images (required) file
     * @param-field threshold integer min 0 max 32
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.find-duplicates')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function findDuplicates(array $params = [], array $options = [])
    {
        return $this->client->call('images.find-duplicates', $params, $options);
    }

    /**
     * POST /v1/images/frames -- Extract individual frames/pages from an animated GIF/WebP or multi-page TIFF
     *
     * @param-field images (required) file
     * @param-field frames string
     * @param-field format string one of png|jpeg|webp
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.frames')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function frames(array $params = [], array $options = [])
    {
        return $this->client->call('images.frames', $params, $options);
    }

    /**
     * POST /v1/images/grid -- Arrange multiple images into a grid layout
     *
     * @param-field images (required) file
     * @param-field cols integer min 1
     * @param-field cellWidth integer min 1
     * @param-field cellHeight integer min 1
     * @param-field spacing integer min 0 max 500
     * @param-field background string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field labels string one of none|filename|index
     * @param-field labelFontFamily string
     * @param-field labelFontSize integer min 6 max 100
     * @param-field labelColor string
     * @param-field padding integer min 0 max 500
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.grid')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function grid(array $params = [], array $options = [])
    {
        return $this->client->call('images.grid', $params, $options);
    }

    /**
     * POST /v1/images/inspect -- Heavier, multi-check image analysis
     *
     * @param-field images (required) file
     * @param-field checks (required) array
     * @param-field options object
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.inspect')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function inspect(array $params = [], array $options = [])
    {
        return $this->client->call('images.inspect', $params, $options);
    }

    /**
     * POST /v1/images/invisible-watermark -- Invisible watermark
     *
     * @param-field images (required) file
     * @param-field operation string one of embed|extract
     * @param-field message string
     * @param-field key string
     * @param-field strength integer min 1 max 10
     * @param-field format string one of png|jpeg
     * @param-field quality integer min 40 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.invisible-watermark')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function invisibleWatermark(array $params = [], array $options = [])
    {
        return $this->client->call('images.invisible-watermark', $params, $options);
    }

    /**
     * POST /v1/images/meme -- Meme maker
     *
     * @param-field images (required) file
     * @param-field top_text string
     * @param-field bottom_text string
     * @param-field style string one of overlay|bar-top|bar-bottom|bar-both
     * @param-field font string one of impact|sans|serif|mono|comic
     * @param-field uppercase boolean
     * @param-field text_color string
     * @param-field stroke_color string
     * @param-field stroke_width number min 0 max 30
     * @param-field font_size number min 2 max 40
     * @param-field align string one of center|left|right
     * @param-field padding number min 0 max 20
     * @param-field line_height number min 0.8 max 2
     * @param-field max_lines integer min 1 max 8
     * @param-field shadow boolean
     * @param-field bar_color string
     * @param-field bar_text_color string
     * @param-field max_width integer min 100 max 4000
     * @param-field letter_spacing number min -5 max 20
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.meme')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function meme(array $params = [], array $options = [])
    {
        return $this->client->call('images.meme', $params, $options);
    }

    /**
     * POST /v1/images/metadata -- Read, edit or remove the metadata of images (EXIF, GPS, IPTC, XMP, maker notes ...)
     *
     * @param-field images (required) file
     * @param-field mode string one of read|merge|replace|strip|keep
     * @param-field clean string one of all|location|personal
     * @param-field remove array
     * @param-field remove_groups array
     * @param-field set object
     * @param-field includeRawExif boolean
     * @param-field normalizeOrientation boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.metadata')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function metadata(array $params = [], array $options = [])
    {
        return $this->client->call('images.metadata', $params, $options);
    }

    /**
     * POST /v1/images/mockup -- Device mockup
     *
     * @param-field images (required) file
     * @param-field device string one of phone|tablet|laptop|browser|monitor
     * @param-field frame string
     * @param-field background string
     * @param-field width integer min 300 max 4000
     * @param-field padding number min 0 max 40
     * @param-field shadow boolean
     * @param-field fit string one of cover|contain
     * @param-field landscape boolean
     * @param-field address string
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.mockup')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function mockup(array $params = [], array $options = [])
    {
        return $this->client->call('images.mockup', $params, $options);
    }

    /**
     * POST /v1/images/mrz -- Read passport or ID line (MRZ)
     *
     * @param-field images file
     * @param-field text string
     * @param-field type string one of auto|td1|td2|td3
     * @param-field region number min 0.1 max 1
     * @param-field scale number min 1 max 4
     * @param-field verify boolean
     * @param-field dates string one of iso|raw
     * @param-field strict boolean
     * @param-field expiry_pivot integer min 0 max 99
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.mrz')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function mrz(array $params = [], array $options = [])
    {
        return $this->client->call('images.mrz', $params, $options);
    }

    /**
     * POST /v1/images/ocr -- OCR an image to text
     *
     * @param-field images (required) file
     * @param-field languages string
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field clean boolean
     * @param-field output string one of text|pdf|json|tsv|hocr|alto|csv|xlsx
     * @param-field psm integer min 0 max 13
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field tables boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.ocr')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function ocr(array $params = [], array $options = [])
    {
        return $this->client->call('images.ocr', $params, $options);
    }

    /**
     * POST /v1/images/optimize -- Re-encode an image for size/format
     *
     * @param-field images (required) file
     * @param-field format string one of jpeg|png|webp|avif|gif|tiff
     * @param-field quality integer min 1 max 100
     * @param-field targetSizeKB integer min 1
     * @param-field colorSpace string one of srgb|grayscale|cmyk
     * @param-field keepMetadata boolean
     * @param-field progressive boolean
     * @param-field effort integer
     * @param-field chromaSubsampling string one of 4:4:4|4:2:0
     * @param-field lossless boolean
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field maxWidth integer min 1 max 100000
     * @param-field maxHeight integer min 1 max 100000
     * @param-field palette boolean
     * @param-field paletteColours integer min 2 max 256
     * @param-field bitdepth integer min 1 max 16
     * @param-field animated boolean
     * @param-field mozjpeg boolean
     * @param-field smartSubsample boolean
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.optimize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function optimize(array $params = [], array $options = [])
    {
        return $this->client->call('images.optimize', $params, $options);
    }

    /**
     * POST /v1/images/palette -- Color palette
     *
     * @param-field images (required) file
     * @param-field colors integer min 1 max 16
     * @param-field swatch boolean
     * @param-field ignore_white boolean
     * @param-field ignore_black boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.palette')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function palette(array $params = [], array $options = [])
    {
        return $this->client->call('images.palette', $params, $options);
    }

    /**
     * POST /v1/images/parse-code -- Parse code content
     *
     * @param-field images file
     * @param-field content string
     * @param-field formats array
     * @param-field include_raw boolean
     * @param-field validate boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.parse-code')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function parseCode(array $params = [], array $options = [])
    {
        return $this->client->call('images.parse-code', $params, $options);
    }

    /**
     * POST /v1/images/passport-photo -- Passport photo
     *
     * @param-field images (required) file
     * @param-field country string
     * @param-field width_mm number min 10 max 200
     * @param-field height_mm number min 10 max 300
     * @param-field dpi number min 72 max 1200
     * @param-field background string
     * @param-field replace_background boolean
     * @param-field tolerance number min 0 max 100
     * @param-field zoom number min 1 max 4
     * @param-field offset_x number min -1 max 1
     * @param-field offset_y number min -1 max 1
     * @param-field rotate number min -45 max 45
     * @param-field guides boolean
     * @param-field sheet string one of none|4x6|5x7|a4|letter|a6
     * @param-field copies integer min 1 max 60
     * @param-field gap_mm number min 0 max 20
     * @param-field cut_lines boolean
     * @param-field sheet_background string
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.passport-photo')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function passportPhoto(array $params = [], array $options = [])
    {
        return $this->client->call('images.passport-photo', $params, $options);
    }

    /**
     * POST /v1/images/pdf -- Convert image(s) to a PDF
     *
     * @param-field images (required) file
     * @param-field mode string one of perImage|combined
     * @param-field pageSize string one of a4|letter|auto
     * @param-field orientation string one of portrait|landscape
     * @param-field margin number min 0 max 5000
     * @param-field embedFormat string one of jpeg|jpg|png
     * @param-field embedQuality integer min 20 max 100
     * @param-field imageOptions array
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.pdf')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function pdf(array $params = [], array $options = [])
    {
        return $this->client->call('images.pdf', $params, $options);
    }

    /**
     * POST /v1/images/pipeline -- Run an ordered chain of image operations
     *
     * @param-field images (required) file
     * @param-field operations array
     * @param-field watermarkImage file
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.pipeline')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function pipeline(array $params = [], array $options = [])
    {
        return $this->client->call('images.pipeline', $params, $options);
    }

    /**
     * POST /v1/images/placeholder -- Placeholder
     *
     * @param-field width (required) integer min 1 max 10000
     * @param-field height (required) integer min 1 max 10000
     * @param-field background string
     * @param-field color string
     * @param-field text string
     * @param-field pattern string one of none|grid|diagonal|cross
     * @param-field file_type string one of png|jpeg|webp|avif|svg
     * @param-field quality integer min 1 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.placeholder')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function placeholder(array $params = [], array $options = [])
    {
        return $this->client->call('images.placeholder', $params, $options);
    }

    /**
     * POST /v1/images/poster-tiles -- Poster tiling
     *
     * @param-field images (required) file
     * @param-field page string one of a4|a3|a5|letter|legal|tabloid
     * @param-field orientation string one of auto|portrait|landscape
     * @param-field columns integer min 1 max 20
     * @param-field rows integer min 1 max 20
     * @param-field poster_width_cm number min 5 max 600
     * @param-field overlap_mm number min 0 max 50
     * @param-field margin_mm number min 0 max 40
     * @param-field fit string one of cover|stretch|contain
     * @param-field dpi integer min 72 max 400
     * @param-field marks boolean
     * @param-field labels boolean
     * @param-field output string one of pdf|zip
     * @param-field background string
     * @param-field title string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.poster-tiles')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function posterTiles(array $params = [], array $options = [])
    {
        return $this->client->call('images.poster-tiles', $params, $options);
    }

    /**
     * POST /v1/images/profile-picture -- Profile picture maker
     *
     * @param-field images (required) file
     * @param-field shape string one of circle|rounded|squircle|square|hexagon
     * @param-field size integer min 32 max 2048
     * @param-field corner_radius number min 0 max 50
     * @param-field zoom number min 1 max 4
     * @param-field offset_x number min -1 max 1
     * @param-field offset_y number min -1 max 1
     * @param-field mirror boolean
     * @param-field ring_width number min 0 max 100
     * @param-field ring_color string
     * @param-field ring_color2 string
     * @param-field backdrop string
     * @param-field shadow boolean
     * @param-field grayscale boolean
     * @param-field brightness number min 0.2 max 2
     * @param-field contrast number min 0.2 max 2
     * @param-field saturation number min 0 max 3
     * @param-field sharpen boolean
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.profile-picture')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function profilePicture(array $params = [], array $options = [])
    {
        return $this->client->call('images.profile-picture', $params, $options);
    }

    /**
     * POST /v1/images/qr -- Generate a QR code
     *
     * @param-field logo file
     * @param-field text (required) string
     * @param-field file_type string one of png|svg|pdf
     * @param-field color string
     * @param-field background string
     * @param-field size integer min 64 max 4096
     * @param-field margin integer min 0 max 16
     * @param-field error_correction string one of L|M|Q|H
     * @param-field transparent boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.qr')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function qr(array $params = [], array $options = [])
    {
        return $this->client->call('images.qr', $params, $options);
    }

    /**
     * POST /v1/images/qr-styled -- Styled QR code
     *
     * @param-field text (required) string
     * @param-field logo file
     * @param-field file_type string one of png|jpeg|webp|svg
     * @param-field size number min 100 max 4000
     * @param-field margin integer min 0 max 20
     * @param-field error_correction string one of L|M|Q|H
     * @param-field body string one of square|rounded|dots|diamond|star
     * @param-field module_scale number min 0.4 max 1
     * @param-field eye_frame string one of square|rounded|circle|leaf
     * @param-field eye_ball string one of square|rounded|circle|diamond
     * @param-field color string
     * @param-field color2 string
     * @param-field gradient string one of none|linear|radial
     * @param-field gradient_angle number min 0 max 360
     * @param-field eye_color string
     * @param-field eye_ball_color string
     * @param-field background string
     * @param-field logo_size number min 5 max 30
     * @param-field logo_background string
     * @param-field logo_shape string one of square|circle|rounded
     * @param-field logo_padding number min 0 max 3
     * @param-field knockout boolean
     * @param-field frame string one of none|box|banner
     * @param-field label string
     * @param-field frame_color string
     * @param-field label_color string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.qr-styled')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function qrStyled(array $params = [], array $options = [])
    {
        return $this->client->call('images.qr-styled', $params, $options);
    }

    /**
     * POST /v1/images/redact-text -- Redact text in image
     *
     * @param-field images (required) file
     * @param-field terms array
     * @param-field kinds array
     * @param-field whole_word boolean
     * @param-field case_sensitive boolean
     * @param-field mode string one of box|blur|pixelate
     * @param-field fill string
     * @param-field strength number min 1 max 100
     * @param-field padding integer min 0 max 50
     * @param-field languages string
     * @param-field min_confidence number min 0 max 100
     * @param-field report_only boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.redact-text')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function redactText(array $params = [], array $options = [])
    {
        return $this->client->call('images.redact-text', $params, $options);
    }

    /**
     * POST /v1/images/remove-background -- Remove a plain background
     *
     * @param-field images (required) file
     * @param-field background_color string
     * @param-field tolerance integer min 0 max 100
     * @param-field mode string one of edges|all
     * @param-field feather number min 0 max 20
     * @param-field shrink integer min 0 max 20
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.remove-background')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function removeBackground(array $params = [], array $options = [])
    {
        return $this->client->call('images.remove-background', $params, $options);
    }

    /**
     * POST /v1/images/replace-color -- Replace color
     *
     * @param-field images (required) file
     * @param-field from string
     * @param-field sample string
     * @param-field to string
     * @param-field tolerance number min 0 max 100
     * @param-field softness number min 0 max 100
     * @param-field keep_shading boolean
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.replace-color')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function replaceColor(array $params = [], array $options = [])
    {
        return $this->client->call('images.replace-color', $params, $options);
    }

    /**
     * POST /v1/images/resize -- Resize an image
     *
     * @param-field images (required) file
     * @param-field width integer min 1
     * @param-field height integer min 1
     * @param-field resizeMode string one of fit|cover|pad|force
     * @param-field gravity string one of center|north|northeast|east|southeast|south|southwest|west|northwest|entropy|attention
     * @param-field enlarge boolean
     * @param-field trim boolean
     * @param-field trimThreshold integer min 0 max 255
     * @param-field aspectRatio string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field kernel string one of nearest|linear|cubic|mitchell|lanczos2|lanczos3|mks2013|mks2021
     * @param-field focalX number min 0 max 1
     * @param-field focalY number min 0 max 1
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.resize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function resize(array $params = [], array $options = [])
    {
        return $this->client->call('images.resize', $params, $options);
    }

    /**
     * POST /v1/images/resize-physical -- Resize in cm / inches
     *
     * @param-field images (required) file
     * @param-field width number
     * @param-field height number
     * @param-field unit string one of mm|cm|in|pt|px
     * @param-field preset string one of a0|a1|a2|a3|a4|a5|a6|a7|b4|b5|letter|legal|tabloid|photo-10x15|photo-13x18|photo-4x6|photo-5x7|photo-8x10|passport|id-card|business-card|postcard|square-10
     * @param-field orientation string one of auto|portrait|landscape
     * @param-field fit string one of cover|contain|fill|inside|outside
     * @param-field position string one of centre|top|bottom|left|right|top-left|top-right|bottom-left|bottom-right|entropy|attention
     * @param-field fill_color string
     * @param-field upscale boolean
     * @param-field resample string one of lanczos3|lanczos2|cubic|mitchell|nearest
     * @param-field sharpen boolean
     * @param-field bleed number min 0 max 50
     * @param-field min_dpi integer min 10 max 1200
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.resize-physical')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function resizePhysical(array $params = [], array $options = [])
    {
        return $this->client->call('images.resize-physical', $params, $options);
    }

    /**
     * POST /v1/images/scan-cleanup -- Scan cleanup
     *
     * @param-field images (required) file
     * @param-field mode string one of color|gray|bw
     * @param-field deskew boolean
     * @param-field crop boolean
     * @param-field whiten boolean
     * @param-field margin integer min 0 max 500
     * @param-field max_angle number min 1 max 45
     * @param-field threshold integer min 1 max 254
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.scan-cleanup')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function scanCleanup(array $params = [], array $options = [])
    {
        return $this->client->call('images.scan-cleanup', $params, $options);
    }

    /**
     * POST /v1/images/signature -- Signature from a photo
     *
     * @param-field images (required) file
     * @param-field threshold integer min 1 max 254
     * @param-field color string
     * @param-field mode string one of soft|hard
     * @param-field background string
     * @param-field padding integer min 0 max 200
     * @param-field width integer min 0 max 4000
     * @param-field trim boolean
     * @param-field flatten boolean
     * @param-field smooth number min 0 max 5
     * @param-field strength number min 0.3 max 3
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.signature')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function signature(array $params = [], array $options = [])
    {
        return $this->client->call('images.signature', $params, $options);
    }

    /**
     * POST /v1/images/slice -- Cut one image into a cols x rows grid of separate output images
     *
     * @param-field images (required) file
     * @param-field cols (required) integer min 1
     * @param-field rows (required) integer min 1
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.slice')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function slice(array $params = [], array $options = [])
    {
        return $this->client->call('images.slice', $params, $options);
    }

    /**
     * POST /v1/images/social-pack -- Social size pack
     *
     * @param-field images (required) file
     * @param-field platforms array
     * @param-field fit string one of cover|contain|fill
     * @param-field position string
     * @param-field background string
     * @param-field scale number min 0.25 max 3
     * @param-field zip boolean
     * @param-field no_upscale boolean
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.social-pack')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function socialPack(array $params = [], array $options = [])
    {
        return $this->client->call('images.social-pack', $params, $options);
    }

    /**
     * POST /v1/images/sprite-sheet -- Pack multiple images edge-to-edge into one sprite sheet, with a per-image coordinate manifest
     *
     * @param-field images (required) file
     * @param-field cols integer min 1
     * @param-field cellWidth integer min 1
     * @param-field cellHeight integer min 1
     * @param-field background string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field labels string one of none|filename|index
     * @param-field labelFontFamily string
     * @param-field labelFontSize integer min 6 max 100
     * @param-field labelColor string
     * @param-field padding integer min 0 max 500
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.sprite-sheet')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function spriteSheet(array $params = [], array $options = [])
    {
        return $this->client->call('images.sprite-sheet', $params, $options);
    }

    /**
     * POST /v1/images/stamp -- Company stamp
     *
     * @param-field text (required) string
     * @param-field shape string one of round|oval|rectangle|rounded-rectangle
     * @param-field top_text string
     * @param-field bottom_text string
     * @param-field color string
     * @param-field border number min 2 max 40
     * @param-field double_border boolean
     * @param-field size integer min 200 max 1600
     * @param-field rotation number min -45 max 45
     * @param-field distress number min 0 max 100
     * @param-field font string one of sans|serif|mono
     * @param-field stars boolean
     * @param-field background string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.stamp')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function stamp(array $params = [], array $options = [])
    {
        return $this->client->call('images.stamp', $params, $options);
    }

    /**
     * POST /v1/images/sticker -- Sticker outline
     *
     * @param-field images (required) file
     * @param-field width integer min 0 max 100
     * @param-field color string
     * @param-field outer_width integer min 0 max 60
     * @param-field outer_color string
     * @param-field smooth number min 0 max 40
     * @param-field shadow number min 0 max 100
     * @param-field cut_background string one of auto|none
     * @param-field tolerance number min 0 max 100
     * @param-field padding integer min 0 max 200
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.sticker')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function sticker(array $params = [], array $options = [])
    {
        return $this->client->call('images.sticker', $params, $options);
    }

    /**
     * POST /v1/images/svg-edit -- SVG edit
     *
     * @param-field images (required) file
     * @param-field replace_colors object
     * @param-field remove array
     * @param-field set_attributes object
     * @param-field viewbox string
     * @param-field padding number min 0 max 100000
     * @param-field background string
     * @param-field rotate integer min 0 max 270
     * @param-field flip string one of none|horizontal|vertical|both
     * @param-field width number min 1 max 20000
     * @param-field height number min 1 max 20000
     * @param-field remove_metadata boolean
     * @param-field output string one of svg|png
     * @param-field png_width integer min 16 max 8000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.svg-edit')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function svgEdit(array $params = [], array $options = [])
    {
        return $this->client->call('images.svg-edit', $params, $options);
    }

    /**
     * POST /v1/images/svg-optimize -- Optimize SVG
     *
     * @param-field images (required) file
     * @param-field precision integer min 0 max 8
     * @param-field multipass boolean
     * @param-field pretty boolean
     * @param-field keep_viewbox boolean
     * @param-field remove_dimensions boolean
     * @param-field remove_title boolean
     * @param-field keep_ids boolean
     * @param-field remove_scripts boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.svg-optimize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function svgOptimize(array $params = [], array $options = [])
    {
        return $this->client->call('images.svg-optimize', $params, $options);
    }

    /**
     * POST /v1/images/transform -- Crop/resize/rotate/flip/enhance in one call
     *
     * @param-field images (required) file
     * @param-field crop.x integer
     * @param-field crop.y integer
     * @param-field crop.width integer
     * @param-field crop.height integer
     * @param-field resize.width integer min 1
     * @param-field resize.height integer min 1
     * @param-field resize.fit string one of fit|cover|pad|force
     * @param-field resize.enlarge boolean
     * @param-field resize.gravity string one of center|north|northeast|east|southeast|south|southwest|west|northwest|entropy|attention
     * @param-field rotate.angle integer
     * @param-field flip.axis string one of horizontal|vertical
     * @param-field enhance.blur number min 0 max 500
     * @param-field enhance.sharpen number min 0 max 10
     * @param-field enhance.grayscale boolean
     * @param-field enhance.sepia boolean
     * @param-field enhance.brightness number min 0 max 2
     * @param-field enhance.saturation number min 0 max 2
     * @param-field enhance.contrast number min 0 max 2
     * @param-field enhance.gamma number min 1 max 3
     * @param-field enhance.threshold integer min 0 max 255
     * @param-field enhance.tint string
     * @param-field enhance.negate boolean
     * @param-field enhance.median integer min 1 max 49
     * @param-field enhance.clahe object
     * @param-field enhance.hue number min -360 max 360
     * @param-field enhance.exposure number min -3 max 3
     * @param-field enhance.emboss boolean
     * @param-field enhance.edgeDetect boolean
     * @param-field enhance.noise number max 100
     * @param-field enhance.vignette number max 1
     * @param-field enhance.vignetteColor string
     * @param-field enhance.pixelate integer min 2 max 500
     * @param-field enhance.posterize integer min 2 max 32
     * @param-field enhance.duotoneShadow string
     * @param-field enhance.duotoneHighlight string
     * @param-field colorSpace string one of srgb|grayscale|cmyk
     * @param-field convolve object
     * @param-field affine object
     * @param-field channelExtract string one of red|green|blue|alpha
     * @param-field background.color string
     * @param-field background.blur number min 0 max 200
     * @param-field padding.top integer min 0
     * @param-field padding.right integer min 0
     * @param-field padding.bottom integer min 0
     * @param-field padding.left integer min 0
     * @param-field padding.all integer min 0
     * @param-field padding.color string
     * @param-field border.width integer min 0
     * @param-field border.color string
     * @param-field border.radius integer min 0
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field resize.kernel string one of nearest|linear|cubic|mitchell|lanczos2|lanczos3|mks2013|mks2021
     * @param-field resize.focalX number min 0 max 1
     * @param-field resize.focalY number min 0 max 1
     * @param-field levels.inputBlack integer min 0 max 254
     * @param-field levels.inputWhite integer min 1 max 255
     * @param-field levels.gamma number min 0.1 max 10
     * @param-field levels.outputBlack integer min 0 max 255
     * @param-field levels.outputWhite integer min 0 max 255
     * @param-field curves object
     * @param-field lut object
     * @param-field autoLevel boolean
     * @param-field autoLevelClip number min 0 max 20
     * @param-field denoise integer min 1 max 3
     * @param-field maskImage file
     * @param-field mask.invert boolean
     * @param-field blendImage file
     * @param-field blend.mode string one of over|multiply|screen|overlay|darken|lighten|color-dodge|color-burn|hard-light|soft-light|difference|exclusion|add|saturate
     * @param-field blend.opacity number min 0 max 1
     * @param-field blend.fit string one of cover|contain|fill
     * @param-field blend.gravity string one of center|north|northeast|east|southeast|south|southwest|west|northwest
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.transform')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function transform(array $params = [], array $options = [])
    {
        return $this->client->call('images.transform', $params, $options);
    }

    /**
     * POST /v1/images/variants -- Generate N named variants from one input image
     *
     * @param-field images (required) file
     * @param-field variants (required) array
     * @param-field sharedPreprocessing object
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.variants')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function variants(array $params = [], array $options = [])
    {
        return $this->client->call('images.variants', $params, $options);
    }

    /**
     * POST /v1/images/vectorize -- Trace an image into a vector
     *
     * @param-field images (required) file
     * @param-field file_type string one of svg|pdf
     * @param-field threshold number min 0 max 100
     * @param-field despeckle integer min 0 max 100
     * @param-field smoothing number min 0 max 1.34
     * @param-field tolerance number min 0 max 5
     * @param-field invert boolean
     * @param-field color string
     * @param-field background string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.vectorize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function vectorize(array $params = [], array $options = [])
    {
        return $this->client->call('images.vectorize', $params, $options);
    }

    /**
     * POST /v1/images/watermark -- Watermark an image with text and/or an image overlay
     *
     * @param-field images (required) file
     * @param-field watermark object
     * @param-field watermarkImage file
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field output_format string one of jpeg|png|webp|gif|avif|tiff|bmp|ico|apng|jxl|jp2
     * @param-field quality integer min 1 max 100
     * @param-field lossless boolean
     * @param-field dpi integer min 1 max 1200
     * @param-field colorspace string one of srgb|grayscale|cmyk
     * @param-field icc_profile string one of srgb|p3|cmyk
     * @param-field metadata string one of strip|keep|set
     * @param-field background string
     * @param-field author string
     * @param-field copyright string
     * @param-field description string
     * @param-field gps_latitude number min -90 max 90
     * @param-field gps_longitude number min -180 max 180
     * @param-field gps_altitude number min -1000 max 100000
     * @param-field exif object
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('images.watermark')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function watermark(array $params = [], array $options = [])
    {
        return $this->client->call('images.watermark', $params, $options);
    }

}

/** jobs */
final class ApiJobs
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/jobs/{id}/cancel -- Cancel a still-queued job. A job already running/completed cannot be cancelled.
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('jobs.{id}.cancel')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function cancel(array $params = [], array $options = [])
    {
        return $this->client->call('jobs.{id}.cancel', $params, $options);
    }

    /**
     * GET /v1/jobs/{id} -- Poll a job's status/progress/result
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('jobs.{id}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('jobs.{id}', $params, $options);
    }

    /**
     * GET /v1/jobs -- List the authenticated customer's async jobs
     *
     * @param-field limit integer min 1 max 200
     * @param-field page integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('jobs')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('jobs', $params, $options);
    }

}

/** keys */
final class ApiKeys
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/keys -- Create an additional self-service API key for the authenticated customer. Inherits the plan of the key used to authenticate. The new plaintext secret is returned exactly once, in this response.
     *
     * @param-field label string
     * @param-field expires_at string
     * @param-field expires_in_days integer min 1 max 3650
     * @param-field quota_limit integer min 1
     * @param-field ai_limit number min 1 max 100
     * @param array $params Request parameters keyed by wire name (see $client->schema('keys.post')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function create(array $params = [], array $options = [])
    {
        return $this->client->call('keys.post', $params, $options);
    }

    /**
     * DELETE /v1/keys/{id} -- Delete one of the customer's own API keys, at any time (expired or not)
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('keys.{id}.delete')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function delete(array $params = [], array $options = [])
    {
        return $this->client->call('keys.{id}.delete', $params, $options);
    }

    /**
     * GET /v1/keys -- List the authenticated customer's own API key(s). Metadata only -- prefix/last4/label/status/plan/dates, never the stored secret.
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('keys')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('keys', $params, $options);
    }

    /**
     * POST /v1/keys/{id}/revoke -- Revoke (disable) the authenticated customer's own API key. Irreversible from the customer's side; if this is their only key they will not be able to authenticate again afterwards.
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('keys.{id}.revoke')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function revoke(array $params = [], array $options = [])
    {
        return $this->client->call('keys.{id}.revoke', $params, $options);
    }

    /**
     * POST /v1/keys/{id}/rotate -- Rotate the authenticated customer's own API key. Generates a fresh secret for the same key row; the old secret stops working immediately. The new plaintext is returned exactly once, in this response.
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('keys.{id}.rotate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function rotate(array $params = [], array $options = [])
    {
        return $this->client->call('keys.{id}.rotate', $params, $options);
    }

    /**
     * GET /v1/key/verify -- Verify the caller's own API key and return its plan/entitlement state
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('key.verify')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function verify(array $params = [], array $options = [])
    {
        return $this->client->call('key.verify', $params, $options);
    }

}

/** limits */
final class ApiLimits
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/limits -- The limits that apply to the calling key right now, per endpoint
     *
     * @param-field endpoint string
     * @param array $params Request parameters keyed by wire name (see $client->schema('limits')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('limits', $params, $options);
    }

}

/** meta */
final class ApiMeta
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/capabilities/{section}/{feature} -- Runtime capabilities: one feature
     *
     * @param-field section (required) string
     * @param-field feature (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('capabilities.{section}.{feature}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function capabilitiesFeature(array $params = [], array $options = [])
    {
        return $this->client->call('capabilities.{section}.{feature}', $params, $options);
    }

    /**
     * GET /v1/capabilities/{section} -- Runtime capabilities: one section
     *
     * @param-field section (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('capabilities.{section}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function capabilitiesSection(array $params = [], array $options = [])
    {
        return $this->client->call('capabilities.{section}', $params, $options);
    }

    /**
     * GET /v1/contract -- The canonical Davix H2I API contract (machine-readable)
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contract(array $params = [], array $options = [])
    {
        return $this->client->call('contract', $params, $options);
    }

    /**
     * GET /v1/contract/auth -- Contract: authentication, headers, retry and request policy
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.auth')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractAuth(array $params = [], array $options = [])
    {
        return $this->client->call('contract.auth', $params, $options);
    }

    /**
     * GET /v1/contract/categories -- Contract: categories
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.categories')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractCategories(array $params = [], array $options = [])
    {
        return $this->client->call('contract.categories', $params, $options);
    }

    /**
     * GET /v1/contract/categories/{name} -- Contract: one category
     *
     * @param-field name (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.categories.{name}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractCategory(array $params = [], array $options = [])
    {
        return $this->client->call('contract.categories.{name}', $params, $options);
    }

    /**
     * GET /v1/contract/endpoints/{id} -- Contract: one endpoint
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.endpoints.{id}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEndpoint(array $params = [], array $options = [])
    {
        return $this->client->call('contract.endpoints.{id}', $params, $options);
    }

    /**
     * GET /v1/contract/endpoints/{id}/actions -- Contract: the actions of one endpoint
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.endpoints.{id}.actions')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEndpointActions(array $params = [], array $options = [])
    {
        return $this->client->call('contract.endpoints.{id}.actions', $params, $options);
    }

    /**
     * GET /v1/contract/endpoints/{id}/errors -- Contract: the errors of one endpoint
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.endpoints.{id}.errors')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEndpointErrors(array $params = [], array $options = [])
    {
        return $this->client->call('contract.endpoints.{id}.errors', $params, $options);
    }

    /**
     * GET /v1/contract/endpoints/{id}/examples -- Contract: examples for one endpoint
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.endpoints.{id}.examples')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEndpointExamples(array $params = [], array $options = [])
    {
        return $this->client->call('contract.endpoints.{id}.examples', $params, $options);
    }

    /**
     * GET /v1/contract/endpoints/{id}/fields/{name} -- Contract: one parameter of one endpoint
     *
     * @param-field id (required) string
     * @param-field name (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.endpoints.{id}.fields.{name}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEndpointField(array $params = [], array $options = [])
    {
        return $this->client->call('contract.endpoints.{id}.fields.{name}', $params, $options);
    }

    /**
     * GET /v1/contract/endpoints/{id}/fields -- Contract: the parameters of one endpoint
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.endpoints.{id}.fields')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEndpointFields(array $params = [], array $options = [])
    {
        return $this->client->call('contract.endpoints.{id}.fields', $params, $options);
    }

    /**
     * GET /v1/contract/endpoints/{id}/response -- Contract: the response of one endpoint
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.endpoints.{id}.response')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEndpointResponse(array $params = [], array $options = [])
    {
        return $this->client->call('contract.endpoints.{id}.response', $params, $options);
    }

    /**
     * GET /v1/contract/endpoints -- Contract: endpoint index
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.endpoints')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEndpoints(array $params = [], array $options = [])
    {
        return $this->client->call('contract.endpoints', $params, $options);
    }

    /**
     * GET /v1/contract/enums/{name} -- Contract: one enum
     *
     * @param-field name (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.enums.{name}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEnum(array $params = [], array $options = [])
    {
        return $this->client->call('contract.enums.{name}', $params, $options);
    }

    /**
     * GET /v1/contract/enums -- Contract: enums
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.enums')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractEnums(array $params = [], array $options = [])
    {
        return $this->client->call('contract.enums', $params, $options);
    }

    /**
     * GET /v1/contract/errors/{code} -- Contract: one error code
     *
     * @param-field code (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.errors.{code}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractError(array $params = [], array $options = [])
    {
        return $this->client->call('contract.errors.{code}', $params, $options);
    }

    /**
     * GET /v1/contract/errors -- Contract: error codes
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.errors')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractErrors(array $params = [], array $options = [])
    {
        return $this->client->call('contract.errors', $params, $options);
    }

    /**
     * GET /v1/contract/schemas/{name} -- Contract: one shared response schema
     *
     * @param-field name (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.schemas.{name}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractSchema(array $params = [], array $options = [])
    {
        return $this->client->call('contract.schemas.{name}', $params, $options);
    }

    /**
     * GET /v1/contract/schemas -- Contract: shared response schemas
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('contract.schemas')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function contractSchemas(array $params = [], array $options = [])
    {
        return $this->client->call('contract.schemas', $params, $options);
    }

    /**
     * GET /openapi.json -- This OpenAPI specification
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('openapi.json')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function openapi(array $params = [], array $options = [])
    {
        return $this->client->call('openapi.json', $params, $options);
    }

    /**
     * GET /openapi/categories/{name}.json -- OpenAPI: one category
     *
     * @param-field name (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('openapi.categories.{name}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function openapiCategory(array $params = [], array $options = [])
    {
        return $this->client->call('openapi.categories.{name}', $params, $options);
    }

    /**
     * GET /openapi/endpoints/{id}.json -- OpenAPI: one endpoint
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('openapi.endpoints.{id}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function openapiEndpoint(array $params = [], array $options = [])
    {
        return $this->client->call('openapi.endpoints.{id}', $params, $options);
    }

    /**
     * GET /v1/registry/endpoints/{id} -- Registry: one entry
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('registry.endpoints.{id}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function registryEndpoint(array $params = [], array $options = [])
    {
        return $this->client->call('registry.endpoints.{id}', $params, $options);
    }

}

/** notifications */
final class ApiNotifications
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * DELETE /v1/notifications/{id} -- Delete one of the customer's notifications
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('notifications.{id}.delete')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function delete(array $params = [], array $options = [])
    {
        return $this->client->call('notifications.{id}.delete', $params, $options);
    }

    /**
     * GET /v1/notifications/preferences -- Which notifications you receive
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('notifications.preferences')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function getPreferences(array $params = [], array $options = [])
    {
        return $this->client->call('notifications.preferences', $params, $options);
    }

    /**
     * GET /v1/notifications -- List the authenticated customer's notifications
     *
     * @param-field limit integer min 1 max 100
     * @param-field unread boolean
     * @param-field page integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('notifications')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('notifications', $params, $options);
    }

    /**
     * POST /v1/notifications/{id}/read -- Mark one notification as read
     *
     * @param-field id (required) integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('notifications.{id}.read')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function read(array $params = [], array $options = [])
    {
        return $this->client->call('notifications.{id}.read', $params, $options);
    }

    /**
     * POST /v1/notifications/read-all -- Mark every unread notification as read
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('notifications.read-all')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function readAll(array $params = [], array $options = [])
    {
        return $this->client->call('notifications.read-all', $params, $options);
    }

    /**
     * PUT /v1/notifications/preferences -- Switch notification types on or off
     *
     * @param-field quota.warning boolean
     * @param-field job.completed boolean
     * @param-field job.failed boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('notifications.preferences.put')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function updatePreferences(array $params = [], array $options = [])
    {
        return $this->client->call('notifications.preferences.put', $params, $options);
    }

}

/** pdfs */
final class ApiPdfs
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/pdfs/annotations -- PDF annotations
     *
     * @param-field file (required) file
     * @param-field operation (required) string one of list|remove|flatten
     * @param-field pages string
     * @param-field types array
     * @param-field ids array
     * @param-field author string
     * @param-field include_links boolean
     * @param-field limit integer min 1 max 5000
     * @param-field level string one of all|print|screen
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.annotations')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function annotations(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.annotations', $params, $options);
    }

    /**
     * POST /v1/pdfs/attachments -- List, add, extract, or remove PDF embedded-file attachments
     *
     * @param-field file (required) file
     * @param-field operation (required) string one of list|add|extract|remove
     * @param-field key string
     * @param-field attachment file
     * @param-field filename string
     * @param-field mimetype string
     * @param-field description string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.attachments')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function attachments(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.attachments', $params, $options);
    }

    /**
     * POST /v1/pdfs/auto-rotate -- Auto-rotate pages
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field mode string one of osd|portrait|landscape
     * @param-field min_confidence number min 0 max 100
     * @param-field direction string one of clockwise|counterclockwise
     * @param-field dpi integer min 72 max 400
     * @param-field dry_run boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.auto-rotate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function autoRotate(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.auto-rotate', $params, $options);
    }

    /**
     * POST /v1/pdfs/bates -- Bates numbering
     *
     * @param-field prefix string
     * @param-field suffix string
     * @param-field start integer min 0 max 999999999
     * @param-field step integer min 1 max 1000
     * @param-field digits integer min 1 max 12
     * @param-field position string one of bottom-right|bottom-left|bottom-center|top-right|top-left|top-center
     * @param-field font_size number min 6 max 36
     * @param-field margin number min 0 max 200
     * @param-field color string
     * @param-field background string
     * @param-field pages string
     * @param-field file (required) file
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.bates')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function bates(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.bates', $params, $options);
    }

    /**
     * POST /v1/pdfs/bookmarks -- Bookmarks, table of contents and page labels
     *
     * @param-field file (required) file
     * @param-field operation (required) string one of list|set|clear|toc|labels
     * @param-field bookmarks array
     * @param-field labels array
     * @param-field toc_title string
     * @param-field toc_depth integer min 1 max 8
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.bookmarks')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function bookmarks(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.bookmarks', $params, $options);
    }

    /**
     * POST /v1/pdfs/compare -- Compare two PDFs: line-level text diff or per-page visual diff
     *
     * @param-field fileA (required) file
     * @param-field fileB (required) file
     * @param-field mode string one of text|visual|pages
     * @param-field pages string
     * @param-field dpi integer min 30 max 300
     * @param-field threshold number min 0 max 1
     * @param-field region object
     * @param-field sideBySide boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field fileA_url string
     * @param-field fileB_url string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.compare')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function compare(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.compare', $params, $options);
    }

    /**
     * POST /v1/pdfs/cover -- Add a cover page
     *
     * @param-field file (required) file
     * @param-field image file
     * @param-field title string
     * @param-field subtitle string
     * @param-field author string
     * @param-field date string
     * @param-field lines array
     * @param-field background string
     * @param-field align string one of left|center|right
     * @param-field size string
     * @param-field fontFamily string
     * @param-field color string
     * @param-field lang string
     * @param-field direction string one of auto|ltr|rtl
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.cover')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function cover(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.cover', $params, $options);
    }

    /**
     * POST /v1/pdfs/dark-mode -- Dark mode PDF
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field mode string one of invert|night|sepia
     * @param-field strength number min 0 max 100
     * @param-field tint string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.dark-mode')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function darkMode(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.dark-mode', $params, $options);
    }

    /**
     * POST /v1/pdfs/decode-codes -- Read codes in a PDF
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field dpi integer min 72 max 400
     * @param-field formats array
     * @param-field try_harder boolean
     * @param-field unique boolean
     * @param-field include_position boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.decode-codes')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function decodeCodes(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.decode-codes', $params, $options);
    }

    /**
     * POST /v1/pdfs/dedupe-pages -- Remove duplicate pages
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field similarity number min 50 max 100
     * @param-field keep string one of first|last
     * @param-field consecutive_only boolean
     * @param-field text_check boolean
     * @param-field dpi integer min 30 max 200
     * @param-field dark_level integer min 50 max 250
     * @param-field report_only boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.dedupe-pages')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function dedupePages(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.dedupe-pages', $params, $options);
    }

    /**
     * POST /v1/pdfs/delete-by-content -- Delete pages by content
     *
     * @param-field file (required) file
     * @param-field terms (required) array
     * @param-field match string one of any|all
     * @param-field action string one of delete|keep
     * @param-field case_sensitive boolean
     * @param-field whole_word boolean
     * @param-field pages string
     * @param-field report_only boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.delete-by-content')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function deleteByContent(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.delete-by-content', $params, $options);
    }

    /**
     * POST /v1/pdfs/extract -- Extract a page range or per-page/per-range documents
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field output string one of single|perPage|perRange
     * @param-field prefix string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.extract')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function extract(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.extract', $params, $options);
    }

    /**
     * POST /v1/pdfs/forms -- Fill/flatten/list/create AcroForm fields
     *
     * @param-field file (required) file
     * @param-field data file
     * @param-field operation string one of flatten|fill|fillAndFlatten|listFields|createField|editField|exportData|importData
     * @param-field format string one of json|fdf|xfdf
     * @param-field fields object
     * @param-field editFields array
     * @param-field newFields array
     * @param-field flattenForms boolean
     * @param-field generateAppearances boolean
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.forms')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function forms(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.forms', $params, $options);
    }

    /**
     * POST /v1/pdfs/forms-bulk -- Bulk fill forms
     *
     * @param-field file (required) file
     * @param-field data_file (required) file
     * @param-field mapping object
     * @param-field flatten boolean
     * @param-field output string one of zip|merged
     * @param-field name_column string
     * @param-field prefix string
     * @param-field max integer min 1 max 500
     * @param-field skip_empty boolean
     * @param-field ignore_unknown boolean
     * @param-field true_values string
     * @param-field strict_values boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.forms-bulk')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function formsBulk(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.forms-bulk', $params, $options);
    }

    /**
     * POST /v1/pdfs/headers-footers -- Add headers, footers and page numbers
     *
     * @param-field file (required) file
     * @param-field header string
     * @param-field footer string
     * @param-field page_numbers string
     * @param-field numbering string one of arabic|roman|ROMAN|alpha|ALPHA
     * @param-field start_at integer
     * @param-field skip_first boolean
     * @param-field pages string
     * @param-field margin number min 0 max 300
     * @param-field fontFamily string
     * @param-field fontSize integer min 6 max 400
     * @param-field fontWeight string
     * @param-field italic boolean
     * @param-field color string
     * @param-field lang string
     * @param-field direction string one of auto|ltr|rtl
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.headers-footers')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function headersFooters(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.headers-footers', $params, $options);
    }

    /**
     * POST /v1/pdfs/images -- Extract embedded raster images
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field format string one of png|jpeg|webp
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.images')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function images(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.images', $params, $options);
    }

    /**
     * POST /v1/pdfs/ink-coverage -- Ink coverage
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field color_threshold number min 0 max 100
     * @param-field limit number min 0 max 400
     * @param-field price_color number min 0 max 1000
     * @param-field price_black_white number min 0 max 1000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.ink-coverage')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function inkCoverage(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.ink-coverage', $params, $options);
    }

    /**
     * POST /v1/pdfs/inspect -- Structure/fonts/signatures/security analysis
     *
     * @param-field file (required) file
     * @param-field checks array
     * @param-field pdfaFlavour string one of auto|1a|1b|2a|2b|2u|3a|3b|3u
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.inspect')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function inspect(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.inspect', $params, $options);
    }

    /**
     * POST /v1/pdfs/interleave -- Interleave scans
     *
     * @param-field file (required) file
     * @param-field other (required) file
     * @param-field reverse_second boolean
     * @param-field reverse_first boolean
     * @param-field step integer min 1 max 20
     * @param-field start_with string one of first|second
     * @param-field leftover string one of keep|drop|error
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.interleave')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function interleave(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.interleave', $params, $options);
    }

    /**
     * POST /v1/pdfs/layers -- PDF layers
     *
     * @param-field file (required) file
     * @param-field operation string one of list|set
     * @param-field show array
     * @param-field hide array
     * @param-field show_all boolean
     * @param-field hide_all boolean
     * @param-field case_sensitive boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.layers')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function layers(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.layers', $params, $options);
    }

    /**
     * POST /v1/pdfs/layout -- Crop, resize or impose a PDF as a booklet
     *
     * @param-field file (required) file
     * @param-field operation (required) string one of crop|resize|booklet
     * @param-field pages string
     * @param-field margin number
     * @param-field margins object
     * @param-field box object
     * @param-field permanent boolean
     * @param-field size string
     * @param-field fit string one of contain|cover|stretch|none
     * @param-field orientation string one of auto|portrait|landscape|keep
     * @param-field background string
     * @param-field sheet string
     * @param-field binding string one of left|right
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.layout')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function layout(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.layout', $params, $options);
    }

    /**
     * POST /v1/pdfs/links -- Links in a PDF
     *
     * @param-field file (required) file
     * @param-field operation string one of list|check|remove|auto-link
     * @param-field pages string
     * @param-field kind string one of all|external|internal|email
     * @param-field pattern string
     * @param-field email boolean
     * @param-field www boolean
     * @param-field max_checks integer min 1 max 50
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.links')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function links(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.links', $params, $options);
    }

    /**
     * POST /v1/pdfs/manipulate -- Rotate/delete/reorder/resize/annotate/bookmark/link/stamp pages
     *
     * @param-field file (required) file
     * @param-field stampImages file
     * @param-field operations (required) array
     * @param-field flattenAnnotations string one of all|print|screen
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.manipulate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function manipulate(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.manipulate', $params, $options);
    }

    /**
     * POST /v1/pdfs/merge -- Merge 2+ PDFs into one
     *
     * @param-field files (required) file
     * @param-field sortByName boolean
     * @param-field mode string one of concatenate|collate
     * @param-field collateSize integer min 1 max 100
     * @param-field blankSeparator boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.merge')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function merge(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.merge', $params, $options);
    }

    /**
     * POST /v1/pdfs/metadata -- Read, edit or remove PDF metadata (document information, XMP ...)
     *
     * @param-field file (required) file
     * @param-field mode string one of read|merge|replace|strip|keep
     * @param-field clean string one of all|location|personal
     * @param-field remove array
     * @param-field remove_groups array
     * @param-field set object
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.metadata')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function metadata(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.metadata', $params, $options);
    }

    /**
     * POST /v1/pdfs/ocr -- OCR scanned PDFs to text and/or a searchable PDF
     *
     * @param-field file (required) file
     * @param-field languages string
     * @param-field deskew boolean
     * @param-field denoise boolean
     * @param-field clean boolean
     * @param-field output string one of text|pdf|pdfa|docx|json|tsv|hocr|alto
     * @param-field mode string one of auto|table
     * @param-field tables boolean
     * @param-field force boolean
     * @param-field pages string
     * @param-field dpi integer min 150 max 400
     * @param-field psm integer min 0 max 13
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.ocr')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function ocr(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.ocr', $params, $options);
    }

    /**
     * POST /v1/pdfs/optimize -- Reduce PDF size / repair structure
     *
     * @param-field file (required) file
     * @param-field recompressImages boolean
     * @param-field imageQuality integer min 1 max 100
     * @param-field imageColorSpace string one of srgb|grayscale
     * @param-field repair boolean
     * @param-field profile string one of screen|ebook|printer|prepress
     * @param-field downsample_dpi integer min 36 max 600
     * @param-field grayscale boolean
     * @param-field target_size_kb number min 1
     * @param-field linearize boolean
     * @param-field engine string one of sharp|qpdf|gs
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.optimize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function optimize(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.optimize', $params, $options);
    }

    /**
     * POST /v1/pdfs/outline-text -- Text to outlines
     *
     * @param-field file (required) file
     * @param-field compatibility string one of 1.4|1.5|1.6|1.7
     * @param-field quality string one of keep|screen|ebook|printer|prepress
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.outline-text')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function outlineText(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.outline-text', $params, $options);
    }

    /**
     * POST /v1/pdfs/place-signature -- Place signature on a PDF
     *
     * @param-field file (required) file
     * @param-field signature (required) file
     * @param-field pages string
     * @param-field position string one of bottom-right|bottom-left|bottom-center|top-right|top-left|top-center|center
     * @param-field x number
     * @param-field y number
     * @param-field unit string one of pt|percent
     * @param-field width number
     * @param-field margin number
     * @param-field opacity number min 0.05 max 1
     * @param-field rotation number min -180 max 180
     * @param-field anchor_text string
     * @param-field anchor_position string one of right|left|below|above|over
     * @param-field anchor_offset_x number min -500 max 500
     * @param-field anchor_offset_y number min -500 max 500
     * @param-field anchor_occurrence string one of first|last|all
     * @param-field trim boolean
     * @param-field remove_background boolean
     * @param-field background_level integer min 100 max 254
     * @param-field date boolean
     * @param-field date_text string
     * @param-field label string
     * @param-field text_size number min 5 max 36
     * @param-field text_color string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.place-signature')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function placeSignature(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.place-signature', $params, $options);
    }

    /**
     * POST /v1/pdfs/preflight -- Print preflight
     *
     * @param-field file (required) file
     * @param-field profile string one of web|print|prepress
     * @param-field pages string
     * @param-field min_ppi integer min 30 max 1200
     * @param-field bleed number min 0 max 20
     * @param-field check_fonts boolean
     * @param-field check_images boolean
     * @param-field check_boxes boolean
     * @param-field check_sizes boolean
     * @param-field flag_transparency boolean
     * @param-field strict boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.preflight')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function preflight(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.preflight', $params, $options);
    }

    /**
     * POST /v1/pdfs/print-marks -- Print marks
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field marks array
     * @param-field bleed number min 0 max 20
     * @param-field offset number min 0 max 20
     * @param-field length number min 2 max 20
     * @param-field weight number min 0.1 max 3
     * @param-field slug number min 0 max 60
     * @param-field color string one of registration|black
     * @param-field info string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.print-marks')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function printMarks(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.print-marks', $params, $options);
    }

    /**
     * POST /v1/pdfs/redact -- Secure burn-in redaction: affected pages are rasterized with opaque black boxes and rebuilt in a new PDF -- no text/objects survive underneath
     *
     * @param-field file (required) file
     * @param-field permanent (required) boolean
     * @param-field targets array
     * @param-field searchText array
     * @param-field patterns array
     * @param-field caseSensitive boolean
     * @param-field applyRedactAnnotations boolean
     * @param-field dpi integer min 72 max 300
     * @param-field padding number min 0 max 20
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.redact')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function redact(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.redact', $params, $options);
    }

    /**
     * POST /v1/pdfs/remove-blank -- Remove blank pages
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field threshold number min 0 max 20
     * @param-field margin number min 0 max 40
     * @param-field white_level integer min 50 max 254
     * @param-field ignore_specks number min 0 max 5
     * @param-field dpi integer min 72 max 400
     * @param-field keep_first boolean
     * @param-field text_check boolean
     * @param-field report_only boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.remove-blank')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function removeBlank(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.remove-blank', $params, $options);
    }

    /**
     * POST /v1/pdfs/replace-text -- Find and replace text in a PDF
     *
     * @param-field file (required) file
     * @param-field find string
     * @param-field replace string
     * @param-field rules array
     * @param-field pages string
     * @param-field case_sensitive boolean
     * @param-field whole_word boolean
     * @param-field font string one of helvetica|helvetica-bold|times|courier
     * @param-field color string
     * @param-field background string
     * @param-field shrink_to_fit boolean
     * @param-field remove_original boolean
     * @param-field dpi integer min 72 max 300
     * @param-field max_replacements integer min 1 max 1000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.replace-text')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function replaceText(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.replace-text', $params, $options);
    }

    /**
     * POST /v1/pdfs/sanitize -- Sanitize a PDF
     *
     * @param-field file (required) file
     * @param-field remove array
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.sanitize')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function sanitize(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.sanitize', $params, $options);
    }

    /**
     * POST /v1/pdfs/search -- Search in a PDF
     *
     * @param-field file (required) file
     * @param-field query (required) string
     * @param-field pages string
     * @param-field case_sensitive boolean
     * @param-field whole_word boolean
     * @param-field max_results integer min 1 max 1000
     * @param-field context integer min 0 max 200
     * @param-field highlight boolean
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.search')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function search(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.search', $params, $options);
    }

    /**
     * POST /v1/pdfs/security -- Encrypt or decrypt a PDF
     *
     * @param-field file (required) file
     * @param-field operation (required) string one of encrypt|decrypt
     * @param-field userPassword string
     * @param-field ownerPassword string
     * @param-field password string
     * @param-field keyLength integer one of 40|128|256
     * @param-field permissions object
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.security')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function security(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.security', $params, $options);
    }

    /**
     * POST /v1/pdfs/sign -- Add a genuine PKCS#7 digital signature to a PDF, using a caller-supplied certificate/key
     *
     * @param-field file (required) file
     * @param-field certificateId integer min 1
     * @param-field certPem string
     * @param-field keyPem string
     * @param-field reason string
     * @param-field signerName string
     * @param-field contactInfo string
     * @param-field location string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.sign')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function sign(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.sign', $params, $options);
    }

    /**
     * POST /v1/pdfs/split -- Split a PDF
     *
     * @param-field file (required) file
     * @param-field mode (required) string one of every|bookmarks|blank|size
     * @param-field every integer min 1
     * @param-field level integer min 1 max 8
     * @param-field max_size_mb number min 0.02
     * @param-field keep_blank boolean
     * @param-field prefix string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.split')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function split(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.split', $params, $options);
    }

    /**
     * POST /v1/pdfs/split-by-code -- Split scan by barcode
     *
     * @param-field file (required) file
     * @param-field mode string one of separator|value
     * @param-field pattern string
     * @param-field remove_separators boolean
     * @param-field unmatched string one of previous|own
     * @param-field name_from_code boolean
     * @param-field prefix string
     * @param-field pages string
     * @param-field dpi integer min 72 max 400
     * @param-field formats array
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.split-by-code')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function splitByCode(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.split-by-code', $params, $options);
    }

    /**
     * POST /v1/pdfs/tables -- Extract tables from a PDF
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field format string one of json|csv|xlsx
     * @param-field table integer min 1
     * @param-field min_confidence number min 0 max 1
     * @param-field min_rows integer min 2 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field output_bundle string one of zip
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.tables')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function tables(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.tables', $params, $options);
    }

    /**
     * POST /v1/pdfs/text -- Extract the PDF text layer (not OCR), optionally as heuristic Markdown or HTML
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field layout boolean
     * @param-field format string one of text|markdown|html
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.text')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function text(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.text', $params, $options);
    }

    /**
     * POST /v1/pdfs/to-images -- Rasterize PDF pages to images
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field format string one of jpeg|jpg|png|webp
     * @param-field width integer min 1
     * @param-field height integer min 1
     * @param-field dpi integer min 1
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.to-images')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function toImages(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.to-images', $params, $options);
    }

    /**
     * POST /v1/pdfs/to-long-image -- PDF to one long image
     *
     * @param-field file (required) file
     * @param-field pages string
     * @param-field dpi integer min 36 max 300
     * @param-field width integer min 100 max 4000
     * @param-field gap integer min 0 max 400
     * @param-field gap_color string
     * @param-field background string
     * @param-field format string one of png|jpeg|webp
     * @param-field quality integer min 1 max 100
     * @param-field max_height integer min 500 max 100000
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.to-long-image')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function toLongImage(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.to-long-image', $params, $options);
    }

    /**
     * POST /v1/pdfs/validate -- Validate PDF/A and accessibility
     *
     * @param-field file (required) file
     * @param-field standards array
     * @param-field pdfa_flavour string one of auto|1a|1b|2a|2b|2u|3a|3b|3u
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.validate')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function validate(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.validate', $params, $options);
    }

    /**
     * POST /v1/pdfs/verify-signature -- Verify the digital signatures of a PDF
     *
     * @param-field file (required) file
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.verify-signature')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function verifySignature(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.verify-signature', $params, $options);
    }

    /**
     * POST /v1/pdfs/watermark -- Watermark every page of a PDF, or overlay/underlay another PDF onto it
     *
     * @param-field file (required) file
     * @param-field watermarkText string
     * @param-field watermarkImage file
     * @param-field pages string
     * @param-field opacity number min 0 max 1
     * @param-field margin integer min 0 max 5000
     * @param-field position string one of center|top-left|top-right|bottom-left|bottom-right|top|bottom|left|right
     * @param-field fontSize integer min 1 max 400
     * @param-field color string
     * @param-field watermarkScale number min 0.01 max 1
     * @param-field pageNumberTemplate string
     * @param-field mode string one of stamp|overlay|underlay
     * @param-field overlayFile file
     * @param-field to string
     * @param-field from string
     * @param-field repeat string
     * @param-field output_bundle string one of zip
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('pdfs.watermark')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function watermark(array $params = [], array $options = [])
    {
        return $this->client->call('pdfs.watermark', $params, $options);
    }

}

/** presets */
final class ApiPresets
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/presets -- Create a preset
     *
     * @param-field name (required) string
     * @param-field endpoint (required) string
     * @param-field parameters (required) object
     * @param array $params Request parameters keyed by wire name (see $client->schema('presets.post')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function create(array $params = [], array $options = [])
    {
        return $this->client->call('presets.post', $params, $options);
    }

    /**
     * DELETE /v1/presets/{id} -- Delete a preset
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('presets.{id}.delete')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function delete(array $params = [], array $options = [])
    {
        return $this->client->call('presets.{id}.delete', $params, $options);
    }

    /**
     * GET /v1/presets/{id} -- Read a preset
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('presets.{id}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('presets.{id}', $params, $options);
    }

    /**
     * GET /v1/presets -- List presets
     *
     * @param-field endpoint string
     * @param array $params Request parameters keyed by wire name (see $client->schema('presets')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('presets', $params, $options);
    }

    /**
     * PUT /v1/presets/{id} -- Update a preset
     *
     * @param-field id (required) string
     * @param-field name string
     * @param-field parameters object
     * @param array $params Request parameters keyed by wire name (see $client->schema('presets.{id}.put')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function update(array $params = [], array $options = [])
    {
        return $this->client->call('presets.{id}.put', $params, $options);
    }

}

/** registry */
final class ApiRegistry
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/registry -- The one authoritative endpoint registry: every public endpoint with its full parameter schema, quota bucket and job-eligibility flag. Studio builds its operation sidebar and parameter forms from it.
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('registry')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('registry', $params, $options);
    }

}

/** render */
final class ApiRender
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/render/calendar -- Calendar page
     *
     * @param-field view string one of month|year|week
     * @param-field year integer min 1900 max 2200
     * @param-field month integer min 1 max 12
     * @param-field date string
     * @param-field locale string
     * @param-field week_start string one of monday|sunday|saturday
     * @param-field week_numbers boolean
     * @param-field mark_weekends boolean
     * @param-field weekend_days array
     * @param-field adjacent_days boolean
     * @param-field events array
     * @param-field holidays array
     * @param-field today string
     * @param-field ruled_lines boolean
     * @param-field notes string
     * @param-field accent string
     * @param-field paper string one of a4|letter|a3
     * @param-field orientation string one of landscape|portrait
     * @param-field output string one of png|pdf
     * @param-field scale number min 1 max 3
     * @param-field theme string one of light|dark|warm|mono
     * @param-field palette string one of default|pastel|vivid|mono|ocean|sunset
     * @param-field font string one of sans|serif|mono|rounded|hand
     * @param-field background string
     * @param-field title string
     * @param-field subtitle string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.calendar')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function calendar(array $params = [], array $options = [])
    {
        return $this->client->call('render.calendar', $params, $options);
    }

    /**
     * POST /v1/render/chart -- Render a chart from data
     *
     * @param-field type string one of bar|line|area|scatter|pie|donut|stacked-bar|grouped-bar|histogram
     * @param-field data array
     * @param-field data_file file
     * @param-field x string
     * @param-field y string
     * @param-field color string
     * @param-field title string
     * @param-field spec object
     * @param-field output string one of svg|png|jpeg|webp|avif|pdf
     * @param-field width integer min 50 max 4000
     * @param-field height integer min 50 max 4000
     * @param-field theme string one of light|dark
     * @param-field scale number min 1 max 3
     * @param-field quality integer min 1 max 100
     * @param-field lang string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.chart')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function chart(array $params = [], array $options = [])
    {
        return $this->client->call('render.chart', $params, $options);
    }

    /**
     * POST /v1/render/code -- Code to image
     *
     * @param-field code (required) string
     * @param-field language string
     * @param-field output string one of png|jpeg|webp|avif
     * @param-field theme string one of github-dark|github|one-dark|one-light|monokai|nord|dracula|night-owl|tokyo-night|solarized-dark|solarized-light|vs-dark|vs
     * @param-field title string
     * @param-field line_numbers boolean
     * @param-field highlight_lines string
     * @param-field window boolean
     * @param-field font_size number min 8 max 40
     * @param-field padding number min 0 max 200
     * @param-field background string
     * @param-field width number min 200 max 4000
     * @param-field scale number min 1 max 3
     * @param-field quality integer min 1 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.code')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function code(array $params = [], array $options = [])
    {
        return $this->client->call('render.code', $params, $options);
    }

    /**
     * POST /v1/render/data-report -- Data report
     *
     * @param-field file (required) file
     * @param-field sheet string
     * @param-field delimiter string
     * @param-field encoding string
     * @param-field header boolean
     * @param-field flatten boolean
     * @param-field infer_types boolean
     * @param-field sections array
     * @param-field columns array
     * @param-field top_values integer min 1 max 20
     * @param-field bins integer min 3 max 60
     * @param-field preview_rows integer min 0 max 100
     * @param-field max_charts integer min 0 max 60
     * @param-field decimals integer min 0 max 8
     * @param-field notes string
     * @param-field source string
     * @param-field show_date boolean
     * @param-field paper string one of a4|letter|a3
     * @param-field landscape boolean
     * @param-field accent string
     * @param-field output string one of pdf|png
     * @param-field width integer min 200 max 4000
     * @param-field height integer min 100 max 8000
     * @param-field scale number min 1 max 3
     * @param-field theme string one of light|dark|warm|mono
     * @param-field palette string one of default|pastel|vivid|mono|ocean|sunset
     * @param-field font string one of sans|serif|mono|rounded|hand
     * @param-field background string
     * @param-field title string
     * @param-field subtitle string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.data-report')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function dataReport(array $params = [], array $options = [])
    {
        return $this->client->call('render.data-report', $params, $options);
    }

    /**
     * POST /v1/render/designs -- Certificate / business card / flyer
     *
     * @param-field design (required) string one of certificate|business-card|flyer
     * @param-field fields (required) object
     * @param-field image file
     * @param-field template string one of classic|modern|bold
     * @param-field paper string
     * @param-field orientation string one of auto|landscape|portrait
     * @param-field side string one of front|back|both
     * @param-field accent string
     * @param-field text_color string
     * @param-field align string one of left|center|right
     * @param-field border boolean
     * @param-field seal boolean
     * @param-field image_position string one of top|left|right|background
     * @param-field direction string one of ltr|rtl
     * @param-field output string one of png|pdf
     * @param-field scale number min 1 max 3
     * @param-field theme string one of light|dark|warm|mono
     * @param-field palette string one of default|pastel|vivid|mono|ocean|sunset
     * @param-field font string one of sans|serif|mono|rounded|hand
     * @param-field background string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.designs')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function designs(array $params = [], array $options = [])
    {
        return $this->client->call('render.designs', $params, $options);
    }

    /**
     * POST /v1/render/diagram -- Diagram to image
     *
     * @param-field source (required) string
     * @param-field syntax string one of auto|mermaid|dot
     * @param-field output string one of svg|png|jpeg|webp|avif
     * @param-field theme string one of default|neutral|dark|forest|base
     * @param-field engine string one of dot|neato|fdp|circo|twopi|osage
     * @param-field background string
     * @param-field padding integer min 0 max 400
     * @param-field width integer min 100 max 6000
     * @param-field scale number min 1 max 3
     * @param-field quality integer min 1 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.diagram')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function diagram(array $params = [], array $options = [])
    {
        return $this->client->call('render.diagram', $params, $options);
    }

    /**
     * POST /v1/render/handwriting -- Text to handwriting
     *
     * @param-field file file
     * @param-field text string
     * @param-field paper string one of lined|squared|dotted|blank|legal
     * @param-field ink string
     * @param-field pen string one of fine|medium|thick
     * @param-field font_size number min 12 max 60
     * @param-field line_height number min 1 max 3
     * @param-field messiness number min 0 max 1
     * @param-field slant number min -30 max 30
     * @param-field seed integer min 0 max 2147483647
     * @param-field margin number min 0 max 200
     * @param-field margin_line boolean
     * @param-field paper_color string
     * @param-field line_color string
     * @param-field shrink_to_fit boolean
     * @param-field word_spacing number min 0 max 3
     * @param-field paragraph_indent number min 0 max 200
     * @param-field output string one of png|pdf|svg
     * @param-field width integer min 200 max 4000
     * @param-field height integer min 100 max 8000
     * @param-field scale number min 1 max 3
     * @param-field theme string one of light|dark|warm|mono
     * @param-field palette string one of default|pastel|vivid|mono|ocean|sunset
     * @param-field font string one of sans|serif|mono|rounded|hand
     * @param-field background string
     * @param-field title string
     * @param-field subtitle string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.handwriting')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function handwriting(array $params = [], array $options = [])
    {
        return $this->client->call('render.handwriting', $params, $options);
    }

    /**
     * POST /v1/render/html-to-image -- Render HTML to a PNG/JPEG screenshot
     *
     * @param-field html string
     * @param-field css string
     * @param-field width integer min 1
     * @param-field height integer min 1
     * @param-field format string one of png|jpeg|webp|avif
     * @param-field deviceScaleFactor number min 1 max 3
     * @param-field clip object
     * @param-field waitForSelector string
     * @param-field waitForMilliseconds integer min 0 max 10000
     * @param-field waitUntil string one of load|domcontentloaded|networkidle0|networkidle2
     * @param-field mediaType string one of screen|print
     * @param-field colorScheme string one of light|dark|no-preference
     * @param-field timezone string
     * @param-field locale string
     * @param-field headers object
     * @param-field cookies array
     * @param-field jpegQuality integer min 1 max 100
     * @param-field url string
     * @param-field device string one of iphone-se|iphone-14|iphone-14-pro-max|pixel-7|galaxy-s20|ipad|ipad-pro|android-tablet|laptop|desktop|desktop-4k
     * @param-field userAgent string
     * @param-field blockResources array
     * @param-field waitForFunction string
     * @param-field lang string
     * @param-field fonts array
     * @param-field variables object
     * @param-field templateId string
     * @param-field records array
     * @param-field transparent boolean
     * @param-field fullPage boolean
     * @param-field selector string
     * @param-field scrollTo string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.html-to-image')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function htmlToImage(array $params = [], array $options = [])
    {
        return $this->client->call('render.html-to-image', $params, $options);
    }

    /**
     * POST /v1/render/html-to-pdf -- Render HTML to a PDF
     *
     * @param-field html string
     * @param-field markdown string
     * @param-field text string
     * @param-field css string
     * @param-field width integer min 1
     * @param-field height integer min 1
     * @param-field format string one of A0|A1|A2|A3|A4|A5|A6|Letter|Legal|Tabloid|Ledger
     * @param-field landscape boolean
     * @param-field margin integer
     * @param-field preferCSSPageSize boolean
     * @param-field scale number
     * @param-field printMode boolean
     * @param-field printBackground boolean
     * @param-field deviceScaleFactor number min 1 max 3
     * @param-field waitForSelector string
     * @param-field waitForMilliseconds integer min 0 max 10000
     * @param-field waitUntil string one of load|domcontentloaded|networkidle0|networkidle2
     * @param-field mediaType string one of screen|print
     * @param-field colorScheme string one of light|dark|no-preference
     * @param-field timezone string
     * @param-field locale string
     * @param-field headers object
     * @param-field cookies array
     * @param-field headerTemplate string
     * @param-field footerTemplate string
     * @param-field url string
     * @param-field device string one of iphone-se|iphone-14|iphone-14-pro-max|pixel-7|galaxy-s20|ipad|ipad-pro|android-tablet|laptop|desktop|desktop-4k
     * @param-field userAgent string
     * @param-field blockResources array
     * @param-field waitForFunction string
     * @param-field lang string
     * @param-field fonts array
     * @param-field variables object
     * @param-field templateId string
     * @param-field records array
     * @param-field pageRanges string
     * @param-field outline boolean
     * @param-field tagged boolean
     * @param-field metadata object
     * @param-field pdfa string one of 1b|2b|3b
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.html-to-pdf')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function htmlToPdf(array $params = [], array $options = [])
    {
        return $this->client->call('render.html-to-pdf', $params, $options);
    }

    /**
     * POST /v1/render/labels -- Label sheet
     *
     * @param-field data string
     * @param-field data_file file
     * @param-field template string
     * @param-field layout string one of avery-5160|avery-5161|avery-5163|avery-5167|avery-5262|avery-5160-name|avery-l7160|avery-l7161|avery-l7163|avery-l7651|avery-l7165|a4-2x7|a4-3x8|a4-4x10|custom
     * @param-field paper string one of a4|letter|legal|a5
     * @param-field landscape boolean
     * @param-field columns integer min 1 max 20
     * @param-field rows integer min 1 max 50
     * @param-field label_width_mm number min 5 max 400
     * @param-field label_height_mm number min 5 max 400
     * @param-field margin_top_mm number min 0 max 200
     * @param-field margin_left_mm number min 0 max 200
     * @param-field gap_x_mm number min 0 max 100
     * @param-field gap_y_mm number min 0 max 100
     * @param-field skip integer min 0 max 999
     * @param-field copies integer min 1 max 500
     * @param-field max_labels integer min 1 max 5000
     * @param-field font string one of sans|serif|mono
     * @param-field font_size number min 4 max 72
     * @param-field auto_fit boolean
     * @param-field bold_first_line boolean
     * @param-field line_height number min 0.9 max 2.5
     * @param-field align string one of left|center|right
     * @param-field valign string one of top|middle|bottom
     * @param-field padding_mm number min 0 max 30
     * @param-field direction string one of ltr|rtl
     * @param-field color string
     * @param-field background string
     * @param-field border boolean
     * @param-field radius_mm number min 0 max 30
     * @param-field qr_field string
     * @param-field barcode_field string
     * @param-field barcode_type string one of code128|code39|ean13|ean8|upca|itf14|datamatrix|pdf417
     * @param-field code_size_mm number min 6 max 100
     * @param-field code_position string one of right|left|bottom|top
     * @param-field barcode_text boolean
     * @param-field sheet_title string
     * @param-field page_numbers boolean
     * @param-field output string one of pdf|png
     * @param-field scale number min 1 max 3
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.labels')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function labels(array $params = [], array $options = [])
    {
        return $this->client->call('render.labels', $params, $options);
    }

    /**
     * POST /v1/render/map -- Map chart
     *
     * @param-field points (required) array
     * @param-field projection string one of equirectangular|mercator|equal-earth
     * @param-field view string one of world|fit
     * @param-field bounds array
     * @param-field land_color string
     * @param-field ocean_color string
     * @param-field graticule boolean
     * @param-field labels boolean
     * @param-field connect boolean
     * @param-field legend boolean
     * @param-field radius number min 1 max 60
     * @param-field max_radius number min 4 max 120
     * @param-field size_by string one of fixed|value
     * @param-field color_by string one of single|group|value
     * @param-field opacity number min 0.1 max 1
     * @param-field dot_color string
     * @param-field padding number min 0 max 60
     * @param-field output string one of png|pdf|svg
     * @param-field width integer min 200 max 4000
     * @param-field height integer min 100 max 8000
     * @param-field scale number min 1 max 3
     * @param-field theme string one of light|dark|warm|mono
     * @param-field palette string one of default|pastel|vivid|mono|ocean|sunset
     * @param-field font string one of sans|serif|mono|rounded|hand
     * @param-field background string
     * @param-field title string
     * @param-field subtitle string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.map')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function map(array $params = [], array $options = [])
    {
        return $this->client->call('render.map', $params, $options);
    }

    /**
     * POST /v1/render/math -- Math to image
     *
     * @param-field formula (required) string
     * @param-field output string one of png|jpeg|webp|avif
     * @param-field display string one of block|inline
     * @param-field font_size number min 8 max 200
     * @param-field color string
     * @param-field background string
     * @param-field padding number min 0 max 400
     * @param-field scale number min 1 max 3
     * @param-field quality integer min 1 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.math')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function math(array $params = [], array $options = [])
    {
        return $this->client->call('render.math', $params, $options);
    }

    /**
     * POST /v1/render/model-3d -- 3D model preview
     *
     * @param-field file (required) file
     * @param-field view string one of isometric|front|back|left|right|top|bottom|perspective
     * @param-field up string one of z|y
     * @param-field azimuth number min -360 max 360
     * @param-field elevation number min -90 max 90
     * @param-field projection string one of orthographic|perspective
     * @param-field color string
     * @param-field edges boolean
     * @param-field edge_color string
     * @param-field wireframe boolean
     * @param-field ground_shadow boolean
     * @param-field axes boolean
     * @param-field grid boolean
     * @param-field light_azimuth number min -360 max 360
     * @param-field light_elevation number min 0 max 90
     * @param-field ambient number min 0 max 1
     * @param-field padding number min 0 max 40
     * @param-field turntable integer min 0 max 12
     * @param-field max_faces integer min 1000 max 80000
     * @param-field dimensions boolean
     * @param-field unit string
     * @param-field output string one of png|pdf|svg
     * @param-field width integer min 200 max 4000
     * @param-field height integer min 100 max 8000
     * @param-field scale number min 1 max 3
     * @param-field theme string one of light|dark|warm|mono
     * @param-field palette string one of default|pastel|vivid|mono|ocean|sunset
     * @param-field font string one of sans|serif|mono|rounded|hand
     * @param-field background string
     * @param-field title string
     * @param-field subtitle string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.model-3d')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function model3d(array $params = [], array $options = [])
    {
        return $this->client->call('render.model-3d', $params, $options);
    }

    /**
     * POST /v1/render/resume -- Resume builder
     *
     * @param-field resume (required) object
     * @param-field photo file
     * @param-field template string one of classic|modern|minimal|sidebar|compact
     * @param-field accent string
     * @param-field font string one of sans|serif|mono
     * @param-field font_size number min 8 max 14
     * @param-field paper string one of a4|letter
     * @param-field margin number min 5 max 40
     * @param-field direction string one of ltr|rtl
     * @param-field locale string
     * @param-field date_format string one of short|long|year|numeric
     * @param-field sections array
     * @param-field section_titles object
     * @param-field bullet_style string one of disc|dash|arrow|none
     * @param-field links boolean
     * @param-field one_page boolean
     * @param-field photo_shape string one of circle|rounded|square
     * @param-field output string one of pdf|png
     * @param-field scale number min 1 max 3
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.resume')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function resume(array $params = [], array $options = [])
    {
        return $this->client->call('render.resume', $params, $options);
    }

    /**
     * POST /v1/render/site-capture -- Capture a whole site
     *
     * @param-field url (required) string
     * @param-field urls array
     * @param-field max_pages integer min 1 max 30
     * @param-field depth integer min 0 max 4
     * @param-field scope string one of host|domain|path
     * @param-field include array
     * @param-field exclude array
     * @param-field ignore_query boolean
     * @param-field width integer min 240 max 3840
     * @param-field height integer min 200 max 4000
     * @param-field device string
     * @param-field full_page boolean
     * @param-field max_height integer min 200 max 30000
     * @param-field scale number min 1 max 3
     * @param-field format string one of png|jpeg|webp
     * @param-field quality integer min 1 max 100
     * @param-field wait_until string one of load|domcontentloaded|networkidle0|networkidle2
     * @param-field delay_ms integer min 0 max 10000
     * @param-field scroll boolean
     * @param-field color_scheme string one of light|dark
     * @param-field hide_selectors array
     * @param-field block_resources array
     * @param-field user_agent string
     * @param-field bundle string one of none|zip
     * @param-field time_limit_seconds integer min 10 max 120
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.site-capture')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function siteCapture(array $params = [], array $options = [])
    {
        return $this->client->call('render.site-capture', $params, $options);
    }

    /**
     * POST /v1/render/table -- Table to image
     *
     * @param-field data string
     * @param-field data_file file
     * @param-field title string
     * @param-field output string one of png|jpeg|webp|avif
     * @param-field theme string one of light|dark|blue|green|minimal
     * @param-field striped boolean
     * @param-field borders string one of rows|all|none
     * @param-field font_size number min 8 max 40
     * @param-field padding number min 0 max 200
     * @param-field width number min 200 max 4000
     * @param-field max_rows integer min 1 max 300
     * @param-field background string
     * @param-field lang string
     * @param-field scale number min 1 max 3
     * @param-field quality integer min 1 max 100
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.table')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function table(array $params = [], array $options = [])
    {
        return $this->client->call('render.table', $params, $options);
    }

    /**
     * POST /v1/render/timeline -- Timeline / Gantt
     *
     * @param-field items (required) array
     * @param-field style string one of gantt|timeline
     * @param-field axis string one of auto|day|week|month|quarter|year
     * @param-field show_today boolean
     * @param-field today string
     * @param-field group_rows boolean
     * @param-field show_dates boolean
     * @param-field dependencies boolean
     * @param-field grid boolean
     * @param-field sort string one of input|start|end
     * @param-field padding_days integer min 0 max 365
     * @param-field row_height integer min 18 max 80
     * @param-field label_width integer min 80 max 600
     * @param-field output string one of png|pdf|svg
     * @param-field width integer min 200 max 4000
     * @param-field height integer min 100 max 8000
     * @param-field scale number min 1 max 3
     * @param-field theme string one of light|dark|warm|mono
     * @param-field palette string one of default|pastel|vivid|mono|ocean|sunset
     * @param-field font string one of sans|serif|mono|rounded|hand
     * @param-field background string
     * @param-field title string
     * @param-field subtitle string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.timeline')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function timeline(array $params = [], array $options = [])
    {
        return $this->client->call('render.timeline', $params, $options);
    }

    /**
     * POST /v1/render/visual-check -- Visual change check
     *
     * @param-field file (required) file
     * @param-field other (required) file
     * @param-field mode string one of overlay|side-by-side|mask|blend
     * @param-field threshold number min 0 max 1
     * @param-field ignore_antialiasing boolean
     * @param-field fit string one of strict|cover|contain|stretch
     * @param-field ignore_regions array
     * @param-field max_change_percent number min 0 max 100
     * @param-field highlight_color string
     * @param-field fade number min 0 max 1
     * @param-field draw_boxes boolean
     * @param-field box_grid integer min 4 max 200
     * @param-field min_box_pixels integer min 1 max 100000
     * @param-field gap integer min 0 max 80
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.visual-check')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function visualCheck(array $params = [], array $options = [])
    {
        return $this->client->call('render.visual-check', $params, $options);
    }

    /**
     * POST /v1/render/word-cloud -- Word cloud
     *
     * @param-field file file
     * @param-field text string
     * @param-field words array
     * @param-field language string one of en|de|es|fr|pt|it|none
     * @param-field stopwords array
     * @param-field keep_words array
     * @param-field max_words integer min 5 max 500
     * @param-field min_length integer min 1 max 20
     * @param-field min_count integer min 1 max 1000
     * @param-field numbers boolean
     * @param-field case string one of lower|keep|title
     * @param-field weight string one of count|log|rank
     * @param-field shape string one of rectangle|ellipse|heart
     * @param-field rotation string one of none|quarter|mixed
     * @param-field seed integer min 0 max 2147483647
     * @param-field font_min number min 6 max 100
     * @param-field font_max number min 10 max 400
     * @param-field spacing number min 0 max 30
     * @param-field bold boolean
     * @param-field color string
     * @param-field uniform_color boolean
     * @param-field output string one of png|pdf|svg
     * @param-field width integer min 200 max 4000
     * @param-field height integer min 100 max 8000
     * @param-field scale number min 1 max 3
     * @param-field theme string one of light|dark|warm|mono
     * @param-field palette string one of default|pastel|vivid|mono|ocean|sunset
     * @param-field font string one of sans|serif|mono|rounded|hand
     * @param-field background string
     * @param-field title string
     * @param-field subtitle string
     * @param-field validate_only boolean
     * @param-field presetId string
     * @param-field response string one of url|binary|base64
     * @param-field filename string
     * @param-field filename_template string
     * @param-field app string
     * @param-field source_url string
     * @param-field source_urls array
     * @param-field async boolean
     * @param array $params Request parameters keyed by wire name (see $client->schema('render.word-cloud')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function wordCloud(array $params = [], array $options = [])
    {
        return $this->client->call('render.word-cloud', $params, $options);
    }

}

/** reports */
final class ApiReports
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/reports -- Send the team a short note about a problem (a quick report, not a support ticket)
     *
     * @param-field message (required) string
     * @param-field tool string
     * @param-field area string one of studio|dashboard|plugin
     * @param-field where object
     * @param-field env object
     * @param-field kind string one of manual|error
     * @param-field request_id string
     * @param-field error object
     * @param-field settings object
     * @param-field files array
     * @param-field view object
     * @param-field release string
     * @param-field hp string
     * @param array $params Request parameters keyed by wire name (see $client->schema('reports')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function create(array $params = [], array $options = [])
    {
        return $this->client->call('reports', $params, $options);
    }

}

/** subscription */
final class ApiSubscription
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/subscription -- The authenticated customer's own subscription status, plan detail, and current usage.
     *
     * @param array $params Request parameters keyed by wire name (see $client->schema('subscription')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('subscription', $params, $options);
    }

}

/** templates */
final class ApiTemplates
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * POST /v1/templates -- Create a template
     *
     * @param-field name (required) string
     * @param-field kind string one of html
     * @param-field description string
     * @param-field html (required) string
     * @param-field css string
     * @param-field variables array
     * @param array $params Request parameters keyed by wire name (see $client->schema('templates.post')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function create(array $params = [], array $options = [])
    {
        return $this->client->call('templates.post', $params, $options);
    }

    /**
     * DELETE /v1/templates/{id} -- Delete a template
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('templates.{id}.delete')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function delete(array $params = [], array $options = [])
    {
        return $this->client->call('templates.{id}.delete', $params, $options);
    }

    /**
     * PUT /v1/templates/{id}/file -- Replace the file of a DOCX / ODT template
     *
     * @param-field id (required) string
     * @param-field file (required) file
     * @param-field variables array
     * @param array $params Request parameters keyed by wire name (see $client->schema('templates.{id}.file.put')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function file(array $params = [], array $options = [])
    {
        return $this->client->call('templates.{id}.file.put', $params, $options);
    }

    /**
     * GET /v1/templates/{id} -- Get a template
     *
     * @param-field id (required) string
     * @param array $params Request parameters keyed by wire name (see $client->schema('templates.{id}')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('templates.{id}', $params, $options);
    }

    /**
     * GET /v1/templates -- List templates
     *
     * @param-field kind string one of html|docx
     * @param array $params Request parameters keyed by wire name (see $client->schema('templates')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function list(array $params = [], array $options = [])
    {
        return $this->client->call('templates', $params, $options);
    }

    /**
     * PUT /v1/templates/{id} -- Update a template
     *
     * @param-field id (required) string
     * @param-field name string
     * @param-field description string
     * @param-field html string
     * @param-field css string
     * @param-field variables array
     * @param array $params Request parameters keyed by wire name (see $client->schema('templates.{id}.put')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function update(array $params = [], array $options = [])
    {
        return $this->client->call('templates.{id}.put', $params, $options);
    }

    /**
     * POST /v1/templates/upload -- Create a DOCX / ODT template
     *
     * @param-field name (required) string
     * @param-field description string
     * @param-field file (required) file
     * @param-field variables array
     * @param array $params Request parameters keyed by wire name (see $client->schema('templates.upload')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function upload(array $params = [], array $options = [])
    {
        return $this->client->call('templates.upload', $params, $options);
    }

}

/** usage */
final class ApiUsage
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * GET /v1/usage/activity -- Use over time and per tool
     *
     * @param-field range string
     * @param-field key_id string
     * @param-field tz integer
     * @param array $params Request parameters keyed by wire name (see $client->schema('usage.activity')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function activity(array $params = [], array $options = [])
    {
        return $this->client->call('usage.activity', $params, $options);
    }

    /**
     * GET /v1/usage/breakdown -- Usage activity behind the usage page: per day, per operation, why requests failed, per key, AI cost and jobs, plus what the plan includes
     *
     * @param-field range string one of period|7d|30d|month
     * @param-field key_id string
     * @param-field key string
     * @param array $params Request parameters keyed by wire name (see $client->schema('usage.breakdown')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function breakdown(array $params = [], array $options = [])
    {
        return $this->client->call('usage.breakdown', $params, $options);
    }

    /**
     * GET /v1/usage/calls -- Request log of your keys (time, status, request id, key, operation, size, and the reason for a failure), optionally of one operation
     *
     * @param-field operation string
     * @param-field key_id string
     * @param-field key string
     * @param-field limit integer min 1 max 200
     * @param-field range string one of period|7d|30d|month
     * @param-field before integer min 1
     * @param-field page integer min 1
     * @param array $params Request parameters keyed by wire name (see $client->schema('usage.calls')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function calls(array $params = [], array $options = [])
    {
        return $this->client->call('usage.calls', $params, $options);
    }

    /**
     * GET /v1/usage -- The authenticated customer's own usage: current-period snapshot, per-category totals, recent period history, and (if they have more than one key) a per-key breakdown.
     *
     * @param-field months integer min 1 max 24
     * @param array $params Request parameters keyed by wire name (see $client->schema('usage')).
     * @param array $options idempotencyKey, headers, timeoutMs, maxRetries, retry, validate, strict
     * @return Response
     */
    public function get(array $params = [], array $options = [])
    {
        return $this->client->call('usage', $params, $options);
    }

}
