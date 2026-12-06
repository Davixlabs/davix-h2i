<?php
// GENERATED from the Davix H2I API contract 3.0.0. Do not edit.
// $x = \Davix\H2I\Enums\ImageFormat::WEBP;  \Davix\H2I\Enums\ImageFormat::values() === ["jpeg", ...]
namespace Davix\H2I\Enums;

final class AccountActivityType
{
    const ALL = 'all';
    const SIGNIN = 'signin';
    const KEYS = 'keys';
    const PLAN = 'plan';
    const PROFILE = 'profile';
    const PRIVACY = 'privacy';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'signin', 'keys', 'plan', 'profile', 'privacy'];
    }
}

final class AccountArea
{
    const STUDIO = 'studio';
    const DASHBOARD = 'dashboard';
    const PLUGIN = 'plugin';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['studio', 'dashboard', 'plugin'];
    }
}

final class AccountKind
{
    const MANUAL = 'manual';
    const ERROR = 'error';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['manual', 'error'];
    }
}

final class AccountPrivacyRequestType
{
    const EXPORT = 'export';
    const ERASE = 'erase';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['export', 'erase'];
    }
}

final class AiAnswerStyle
{
    const CONCISE = 'concise';
    const DETAILED = 'detailed';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['concise', 'detailed'];
    }
}

final class AiAspectRatio
{
    const V_1_1 = '1:1';
    const V_16_9 = '16:9';
    const V_9_16 = '9:16';
    const V_4_3 = '4:3';
    const V_3_4 = '3:4';
    const V_3_2 = '3:2';
    const V_2_3 = '2:3';
    const V_21_9 = '21:9';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['1:1', '16:9', '9:16', '4:3', '3:4', '3:2', '2:3', '21:9'];
    }
}

final class AiCategoriesItem
{
    const SEXUAL = 'sexual';
    const NUDITY = 'nudity';
    const VIOLENCE = 'violence';
    const GRAPHIC_INJURY = 'graphic_injury';
    const HATE_SYMBOLS = 'hate_symbols';
    const SELF_HARM = 'self_harm';
    const WEAPONS = 'weapons';
    const DRUGS = 'drugs';
    const MINORS_RISK = 'minors_risk';
    const SPAM_OR_SCAM = 'spam_or_scam';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sexual', 'nudity', 'violence', 'graphic_injury', 'hate_symbols', 'self_harm', 'weapons', 'drugs', 'minors_risk', 'spam_or_scam'];
    }
}

final class AiCategory
{
    const ANY = 'any';
    const SERIF = 'serif';
    const SANS_SERIF = 'sans-serif';
    const MONOSPACE = 'monospace';
    const DISPLAY = 'display';
    const HANDWRITING = 'handwriting';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['any', 'serif', 'sans-serif', 'monospace', 'display', 'handwriting'];
    }
}

final class AiCondition
{
    const NEW = 'new';
    const LIKE_NEW = 'like-new';
    const GOOD = 'good';
    const FAIR = 'fair';
    const FOR_PARTS = 'for-parts';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['new', 'like-new', 'good', 'fair', 'for-parts'];
    }
}

final class AiContentCoverLetterTone
{
    const PROFESSIONAL = 'professional';
    const FRIENDLY = 'friendly';
    const ENTHUSIASTIC = 'enthusiastic';
    const CONFIDENT = 'confident';
    const FORMAL = 'formal';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['professional', 'friendly', 'enthusiastic', 'confident', 'formal'];
    }
}

final class AiContentDocumentFormat
{
    const MARKDOWN = 'markdown';
    const PLAIN = 'plain';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['markdown', 'plain', 'html'];
    }
}

final class AiContentEmailReplyTone
{
    const NEUTRAL = 'neutral';
    const FRIENDLY = 'friendly';
    const PROFESSIONAL = 'professional';
    const APOLOGETIC = 'apologetic';
    const FIRM = 'firm';
    const ENTHUSIASTIC = 'enthusiastic';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['neutral', 'friendly', 'professional', 'apologetic', 'firm', 'enthusiastic'];
    }
}

final class AiContentHtmlDesignStyle
{
    const STYLESHEET = 'stylesheet';
    const INLINE = 'inline';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['stylesheet', 'inline'];
    }
}

final class AiContentListingPlatform
{
    const GENERIC = 'generic';
    const EBAY = 'ebay';
    const ETSY = 'etsy';
    const AMAZON = 'amazon';
    const FACEBOOK = 'facebook';
    const OLX = 'olx';
    const VINTED = 'vinted';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['generic', 'ebay', 'etsy', 'amazon', 'facebook', 'olx', 'vinted'];
    }
}

final class AiContentQuizType
{
    const MULTIPLE_CHOICE = 'multiple_choice';
    const TRUE_FALSE = 'true_false';
    const SHORT_ANSWER = 'short_answer';
    const FLASHCARDS = 'flashcards';
    const MIXED = 'mixed';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['multiple_choice', 'true_false', 'short_answer', 'flashcards', 'mixed'];
    }
}

final class AiContentSocialPostPlatform
{
    const TWITTER = 'twitter';
    const LINKEDIN = 'linkedin';
    const FACEBOOK = 'facebook';
    const INSTAGRAM = 'instagram';
    const THREADS = 'threads';
    const GENERIC = 'generic';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['twitter', 'linkedin', 'facebook', 'instagram', 'threads', 'generic'];
    }
}

final class AiCrop
{
    const HEAD_SHOULDERS = 'head-shoulders';
    const BUST = 'bust';
    const FULL = 'full';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['head-shoulders', 'bust', 'full'];
    }
}

final class AiDialect
{
    const EXCEL = 'excel';
    const SHEETS = 'sheets';
    const LIBREOFFICE = 'libreoffice';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['excel', 'sheets', 'libreoffice'];
    }
}

final class AiDifficulty
{
    const EASY = 'easy';
    const MEDIUM = 'medium';
    const HARD = 'hard';
    const MIXED = 'mixed';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['easy', 'medium', 'hard', 'mixed'];
    }
}

final class AiDocumentsChartOutput
{
    const PNG = 'png';
    const SVG = 'svg';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'svg'];
    }
}

final class AiDocumentsChecklistStrictness
{
    const LENIENT = 'lenient';
    const NORMAL = 'normal';
    const STRICT = 'strict';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['lenient', 'normal', 'strict'];
    }
}

final class AiDocumentsColumnType
{
    const TEXT = 'text';
    const NUMBER = 'number';
    const CATEGORY = 'category';
    const BOOLEAN = 'boolean';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'number', 'category', 'boolean'];
    }
}

final class AiDocumentsDetectPiiTypesItem
{
    const NAME = 'name';
    const EMAIL = 'email';
    const PHONE = 'phone';
    const ADDRESS = 'address';
    const ID_NUMBER = 'id_number';
    const FINANCIAL = 'financial';
    const DATE_OF_BIRTH = 'date_of_birth';
    const HEALTH = 'health';
    const CREDENTIAL = 'credential';
    const IP_ADDRESS = 'ip_address';
    const OTHER = 'other';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['name', 'email', 'phone', 'address', 'id_number', 'financial', 'date_of_birth', 'health', 'credential', 'ip_address', 'other'];
    }
}

final class AiDocumentsEntitiesTypesItem
{
    const PERSON = 'person';
    const ORGANIZATION = 'organization';
    const PLACE = 'place';
    const DATE = 'date';
    const MONEY = 'money';
    const EVENT = 'event';
    const PRODUCT = 'product';
    const LAW = 'law';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['person', 'organization', 'place', 'date', 'money', 'event', 'product', 'law'];
    }
}

final class AiDocumentsFormulaMode
{
    const WRITE = 'write';
    const EXPLAIN = 'explain';
    const FIX = 'fix';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['write', 'explain', 'fix'];
    }
}

final class AiDocumentsHumanizeStrength
{
    const LIGHT = 'light';
    const MEDIUM = 'medium';
    const STRONG = 'strong';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['light', 'medium', 'strong'];
    }
}

final class AiDocumentsHumanizeTone
{
    const CASUAL = 'casual';
    const FRIENDLY = 'friendly';
    const PROFESSIONAL = 'professional';
    const FORMAL = 'formal';
    const CONFIDENT = 'confident';
    const SIMPLE = 'simple';
    const WARM = 'warm';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['casual', 'friendly', 'professional', 'formal', 'confident', 'simple', 'warm'];
    }
}

final class AiDocumentsRewriteStyle
{
    const FORMAL = 'formal';
    const CASUAL = 'casual';
    const CONCISE = 'concise';
    const FRIENDLY = 'friendly';
    const ACADEMIC = 'academic';
    const MARKETING = 'marketing';
    const SIMPLIFIED = 'simplified';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['formal', 'casual', 'concise', 'friendly', 'academic', 'marketing', 'simplified'];
    }
}

final class AiDocumentsSummarizeStyle
{
    const PARAGRAPH = 'paragraph';
    const BULLETS = 'bullets';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['paragraph', 'bullets'];
    }
}

final class AiExport
{
    const NONE = 'none';
    const CSV = 'csv';
    const JSON = 'json';
    const ANKI = 'anki';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'csv', 'json', 'anki'];
    }
}

final class AiFill
{
    const NATURAL = 'natural';
    const PLAIN = 'plain';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['natural', 'plain'];
    }
}

final class AiFocus
{
    const ALL = 'all';
    const SKILLS = 'skills';
    const EXPERIENCE = 'experience';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'skills', 'experience'];
    }
}

final class AiFont
{
    const SANS = 'sans';
    const SERIF = 'serif';
    const MONO = 'mono';
    const ROUNDED = 'rounded';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sans', 'serif', 'mono', 'rounded'];
    }
}

final class AiFormality
{
    const FORMAL = 'formal';
    const INFORMAL = 'informal';
    const NEUTRAL = 'neutral';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['formal', 'informal', 'neutral'];
    }
}

final class AiFormat
{
    const PLAIN = 'plain';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['plain', 'html'];
    }
}

final class AiGaps
{
    const KEEP = 'keep';
    const DROP = 'drop';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'drop'];
    }
}

final class AiGenerationEditMode
{
    const EDIT = 'edit';
    const REPLACE_BACKGROUND = 'replace-background';
    const REMOVE_OBJECT = 'remove-object';
    const REPLACE_OBJECT = 'replace-object';
    const GENERATIVE_FILL = 'generative-fill';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['edit', 'replace-background', 'remove-object', 'replace-object', 'generative-fill'];
    }
}

final class AiGenerationLogoBackground
{
    const TRANSPARENT = 'transparent';
    const WHITE = 'white';
    const BLACK = 'black';
    const COLOR = 'color';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['transparent', 'white', 'black', 'color'];
    }
}

final class AiGenerationLogoStyle
{
    const MINIMAL = 'minimal';
    const MODERN = 'modern';
    const PLAYFUL = 'playful';
    const ELEGANT = 'elegant';
    const BOLD = 'bold';
    const VINTAGE = 'vintage';
    const TECH = 'tech';
    const ORGANIC = 'organic';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['minimal', 'modern', 'playful', 'elegant', 'bold', 'vintage', 'tech', 'organic'];
    }
}

final class AiGenerationPortraitBackground
{
    const KEEP = 'keep';
    const NEUTRAL = 'neutral';
    const OFFICE = 'office';
    const OUTDOOR = 'outdoor';
    const STUDIO_GRAY = 'studio-gray';
    const WHITE = 'white';
    const CUSTOM = 'custom';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'neutral', 'office', 'outdoor', 'studio-gray', 'white', 'custom'];
    }
}

final class AiGenerationPortraitStyle
{
    const PROFESSIONAL_HEADSHOT = 'professional-headshot';
    const LINKEDIN = 'linkedin';
    const PASSPORT_STYLE = 'passport-style';
    const STUDIO = 'studio';
    const CINEMATIC = 'cinematic';
    const OIL_PAINTING = 'oil-painting';
    const WATERCOLOR = 'watercolor';
    const ANIME = 'anime';
    const CARTOON = 'cartoon';
    const PENCIL_SKETCH = 'pencil-sketch';
    const VINTAGE = 'vintage';
    const CUSTOM = 'custom';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['professional-headshot', 'linkedin', 'passport-style', 'studio', 'cinematic', 'oil-painting', 'watercolor', 'anime', 'cartoon', 'pencil-sketch', 'vintage', 'custom'];
    }
}

final class AiGenerationPosterSize
{
    const A4 = 'a4';
    const A3 = 'a3';
    const LETTER = 'letter';
    const TABLOID = 'tabloid';
    const CUSTOM = 'custom';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a4', 'a3', 'letter', 'tabloid', 'custom'];
    }
}

final class AiGenerationProductBackground
{
    const STUDIO_WHITE = 'studio-white';
    const GRADIENT = 'gradient';
    const LIFESTYLE = 'lifestyle';
    const CUSTOM = 'custom';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['studio-white', 'gradient', 'lifestyle', 'custom'];
    }
}

final class AiGenerationRemoveBackgroundOutput
{
    const CUTOUT = 'cutout';
    const MASK = 'mask';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['cutout', 'mask'];
    }
}

final class AiGenerationSketchMode
{
    const SKETCH = 'sketch';
    const ROOM = 'room';
    const TRY_ON = 'try-on';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sketch', 'room', 'try-on'];
    }
}

final class AiGenerationSocialPlatform
{
    const INSTAGRAM_SQUARE = 'instagram-square';
    const INSTAGRAM_STORY = 'instagram-story';
    const TWITTER = 'twitter';
    const FACEBOOK = 'facebook';
    const LINKEDIN = 'linkedin';
    const PINTEREST = 'pinterest';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['instagram-square', 'instagram-story', 'twitter', 'facebook', 'linkedin', 'pinterest'];
    }
}

final class AiGenerationThumbnailPlatform
{
    const YOUTUBE = 'youtube';
    const BLOG = 'blog';
    const GENERIC = 'generic';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['youtube', 'blog', 'generic'];
    }
}

final class AiGrounding
{
    const STRICT = 'strict';
    const FLAG = 'flag';
    const OFF = 'off';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['strict', 'flag', 'off'];
    }
}

final class AiGroupBy
{
    const CATEGORY = 'category';
    const DATE = 'date';
    const MERCHANT = 'merchant';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['category', 'date', 'merchant', 'none'];
    }
}

final class AiImagesCaptionTone
{
    const NEUTRAL = 'neutral';
    const FRIENDLY = 'friendly';
    const PROFESSIONAL = 'professional';
    const PLAYFUL = 'playful';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['neutral', 'friendly', 'professional', 'playful'];
    }
}

final class AiImagesDescribeDetail
{
    const BRIEF = 'brief';
    const STANDARD = 'standard';
    const DETAILED = 'detailed';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['brief', 'standard', 'detailed'];
    }
}

final class AiImagesModerateStrictness
{
    const LOW = 'low';
    const MEDIUM = 'medium';
    const HIGH = 'high';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['low', 'medium', 'high'];
    }
}

final class AiImagesPromptDetail
{
    const SHORT = 'short';
    const MEDIUM = 'medium';
    const LONG = 'long';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['short', 'medium', 'long'];
    }
}

final class AiImagesPromptTarget
{
    const GENERIC = 'generic';
    const MIDJOURNEY = 'midjourney';
    const STABLE_DIFFUSION = 'stable-diffusion';
    const DALL_E = 'dall-e';
    const FLUX = 'flux';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['generic', 'midjourney', 'stable-diffusion', 'dall-e', 'flux'];
    }
}

final class AiInclude
{
    const ENDPOINTS = 'endpoints';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['endpoints'];
    }
}

final class AiIncludeItem
{
    const ENTITIES = 'entities';
    const DATES = 'dates';
    const AMOUNTS = 'amounts';
    const ADDRESSES = 'addresses';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['entities', 'dates', 'amounts', 'addresses'];
    }
}

final class AiKind
{
    const LETTER = 'letter';
    const REPORT = 'report';
    const ARTICLE = 'article';
    const PROPOSAL = 'proposal';
    const MEMO = 'memo';
    const ESSAY = 'essay';
    const PRESS_RELEASE = 'press-release';
    const POLICY = 'policy';
    const OTHER = 'other';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['letter', 'report', 'article', 'proposal', 'memo', 'essay', 'press-release', 'policy', 'other'];
    }
}

final class AiLayout
{
    const STACKED = 'stacked';
    const HORIZONTAL = 'horizontal';
    const MARK_ONLY = 'mark-only';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['stacked', 'horizontal', 'mark-only'];
    }
}

final class AiLength
{
    const SHORT = 'short';
    const MEDIUM = 'medium';
    const LONG = 'long';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['short', 'medium', 'long'];
    }
}

final class AiLevel
{
    const SCHOOL = 'school';
    const HIGH_SCHOOL = 'high-school';
    const UNIVERSITY = 'university';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['school', 'high-school', 'university'];
    }
}

final class AiLikeness
{
    const HIGH = 'high';
    const MEDIUM = 'medium';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['high', 'medium'];
    }
}

final class AiLocale
{
    const COMMA = 'comma';
    const SEMICOLON = 'semicolon';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['comma', 'semicolon'];
    }
}

final class AiMode
{
    const GRAMMAR = 'grammar';
    const SPELLING = 'spelling';
    const BOTH = 'both';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['grammar', 'spelling', 'both'];
    }
}

final class AiNames
{
    const TITLE = 'title';
    const TYPE = 'type';
    const NUMBERED = 'numbered';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['title', 'type', 'numbered'];
    }
}

final class AiOcrFormulaTableTarget
{
    const AUTO = 'auto';
    const LATEX = 'latex';
    const MARKDOWN = 'markdown';
    const CSV = 'csv';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'latex', 'markdown', 'csv', 'html'];
    }
}

final class AiOcrMathFormat
{
    const PLAIN = 'plain';
    const LATEX = 'latex';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['plain', 'latex'];
    }
}

final class AiOnUnsupported
{
    const ERROR = 'error';
    const IGNORE = 'ignore';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['error', 'ignore'];
    }
}

final class AiOutput
{
    const SEPARATE = 'separate';
    const COMBINED = 'combined';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['separate', 'combined'];
    }
}

final class AiOutputFormat
{
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'jpeg', 'webp'];
    }
}

final class AiOutputModality
{
    const TEXT = 'text';
    const IMAGE = 'image';
    const AUDIO = 'audio';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'image', 'audio'];
    }
}

final class AiPrefer
{
    const ANY = 'any';
    const FREE = 'free';
    const SYSTEM = 'system';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['any', 'free', 'system'];
    }
}

final class AiPreserve
{
    const STRUCTURE = 'structure';
    const COLORS = 'colors';
    const SUBJECT = 'subject';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['structure', 'colors', 'subject', 'none'];
    }
}

final class AiQuality
{
    const STANDARD = 'standard';
    const HIGH = 'high';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['standard', 'high'];
    }
}

final class AiRole
{
    const SYSTEM = 'system';
    const USER = 'user';
    const ASSISTANT = 'assistant';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['system', 'user', 'assistant'];
    }
}

final class AiScale
{
    const V_2 = 2;
    const V_4 = 4;

    /** @return array<int,string|int> */
    public static function values()
    {
        return [2, 4];
    }
}

final class AiSeparator
{
    const EMPTY = '_';
    const EMPTY_2 = '-';
    const EMPTY_3 = ' ';
    const EMPTY_4 = '.';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['_', '-', ' ', '.'];
    }
}

final class AiSize
{
    const V_512 = '512';
    const V_1K = '1K';
    const V_2K = '2K';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['512', '1K', '2K'];
    }
}

final class AiStrategy
{
    const AUTO = 'auto';
    const LOCAL = 'local';
    const VISION = 'vision';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'local', 'vision'];
    }
}

final class AiStrength
{
    const LOW = 'low';
    const MEDIUM = 'medium';
    const HIGH = 'high';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['low', 'medium', 'high'];
    }
}

final class AiTargetAspectRatio
{
    const V_1_1 = '1:1';
    const V_16_9 = '16:9';
    const V_9_16 = '9:16';
    const V_4_3 = '4:3';
    const V_3_4 = '3:4';
    const V_3_2 = '3:2';
    const V_2_3 = '2:3';
    const V_21_9 = '21:9';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['1:1', '16:9', '9:16', '4:3', '3:4', '3:2', '2:3', '21:9'];
    }
}

final class AiTargetLength
{
    const SHORTER = 'shorter';
    const SAME = 'same';
    const LONGER = 'longer';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['shorter', 'same', 'longer'];
    }
}

final class AiTextPosition
{
    const TOP = 'top';
    const CENTER = 'center';
    const BOTTOM = 'bottom';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['top', 'center', 'bottom'];
    }
}

final class AiTo
{
    const CSV = 'csv';
    const TSV = 'tsv';
    const JSON = 'json';
    const XLSX = 'xlsx';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['csv', 'tsv', 'json', 'xlsx'];
    }
}

final class AiTone
{
    const NEUTRAL = 'neutral';
    const FRIENDLY = 'friendly';
    const PROFESSIONAL = 'professional';
    const PERSUASIVE = 'persuasive';
    const PLAYFUL = 'playful';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['neutral', 'friendly', 'professional', 'persuasive', 'playful'];
    }
}

final class AiTone2
{
    const NEUTRAL = 'neutral';
    const FRIENDLY = 'friendly';
    const PROFESSIONAL = 'professional';
    const PLAYFUL = 'playful';
    const PERSUASIVE = 'persuasive';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['neutral', 'friendly', 'professional', 'playful', 'persuasive'];
    }
}

final class AiType
{
    const STRING = 'string';
    const NUMBER = 'number';
    const DATE = 'date';
    const CURRENCY = 'currency';
    const BOOLEAN = 'boolean';
    const LIST = 'list';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['string', 'number', 'date', 'currency', 'boolean', 'list'];
    }
}

final class Align
{
    const LEFT = 'left';
    const CENTER = 'center';
    const RIGHT = 'right';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['left', 'center', 'right'];
    }
}

final class Clean
{
    const ALL = 'all';
    const LOCATION = 'location';
    const PERSONAL = 'personal';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'location', 'personal'];
    }
}

final class ColorSpace
{
    const SRGB = 'srgb';
    const GRAYSCALE = 'grayscale';
    const CMYK = 'cmyk';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['srgb', 'grayscale', 'cmyk'];
    }
}

final class DataAction
{
    const AUTO = 'auto';
    const READ = 'read';
    const CREATE = 'create';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'read', 'create'];
    }
}

final class DataAddressType
{
    const HOME = 'home';
    const WORK = 'work';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['home', 'work'];
    }
}

final class DataAggregate
{
    const FIRST = 'first';
    const LAST = 'last';
    const SUM = 'sum';
    const MEAN = 'mean';
    const COUNT = 'count';
    const MIN = 'min';
    const MAX = 'max';
    const MEDIAN = 'median';
    const CONCAT = 'concat';
    const COUNT_DISTINCT = 'count_distinct';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['first', 'last', 'sum', 'mean', 'count', 'min', 'max', 'median', 'concat', 'count_distinct'];
    }
}

final class DataAlgorithm
{
    const LEVENSHTEIN = 'levenshtein';
    const JARO_WINKLER = 'jaro-winkler';
    const TRIGRAM = 'trigram';
    const TOKEN_SORT = 'token-sort';
    const TOKEN_SET = 'token-set';
    const PHONETIC = 'phonetic';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['levenshtein', 'jaro-winkler', 'trigram', 'token-sort', 'token-set', 'phonetic'];
    }
}

final class DataArrayStyle
{
    const INDEX = 'index';
    const COMMA = 'comma';
    const JSON = 'json';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['index', 'comma', 'json'];
    }
}

final class DataBankFrom
{
    const AUTO = 'auto';
    const OFX = 'ofx';
    const QIF = 'qif';
    const MT940 = 'mt940';
    const CAMT053 = 'camt053';
    const TABLE = 'table';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'ofx', 'qif', 'mt940', 'camt053', 'table'];
    }
}

final class DataBankSort
{
    const FILE = 'file';
    const DATE = 'date';
    const DATE_DESC = 'date_desc';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['file', 'date', 'date_desc'];
    }
}

final class DataBankTo
{
    const TABLE = 'table';
    const QIF = 'qif';
    const OFX = 'ofx';
    const CAMT053 = 'camt053';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['table', 'qif', 'ofx', 'camt053'];
    }
}

final class DataBlock
{
    const NONE = 'none';
    const FIRST_LETTER = 'first-letter';
    const PREFIX_3 = 'prefix-3';
    const SOUNDEX = 'soundex';
    const TOKEN = 'token';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'first-letter', 'prefix-3', 'soundex', 'token'];
    }
}

final class DataBorders
{
    const NONE = 'none';
    const HEADER = 'header';
    const ALL = 'all';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'header', 'all'];
    }
}

final class DataCalendarMethod
{
    const PUBLISH = 'PUBLISH';
    const REQUEST = 'REQUEST';
    const CANCEL = 'CANCEL';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['PUBLISH', 'REQUEST', 'CANCEL'];
    }
}

final class DataCalendarSort
{
    const START = 'start';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['start', 'none'];
    }
}

final class DataColumns
{
    const ALL = 'all';
    const COMMON = 'common';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'common'];
    }
}

final class DataConfigFrom
{
    const AUTO = 'auto';
    const JSON = 'json';
    const YAML = 'yaml';
    const TOML = 'toml';
    const INI = 'ini';
    const ENV = 'env';
    const PROPERTIES = 'properties';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'json', 'yaml', 'toml', 'ini', 'env', 'properties'];
    }
}

final class DataConfigTo
{
    const JSON = 'json';
    const YAML = 'yaml';
    const TOML = 'toml';
    const INI = 'ini';
    const ENV = 'env';
    const PROPERTIES = 'properties';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['json', 'yaml', 'toml', 'ini', 'env', 'properties'];
    }
}

final class DataContactsSort
{
    const NAME = 'name';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['name', 'none'];
    }
}

final class DataDateOrder
{
    const AUTO = 'auto';
    const DMY = 'dmy';
    const MDY = 'mdy';
    const YMD = 'ymd';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'dmy', 'mdy', 'ymd'];
    }
}

final class DataDecimal
{
    const AUTO = 'auto';
    const DOT = 'dot';
    const COMMA = 'comma';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'dot', 'comma'];
    }
}

final class DataDedupeOutput
{
    const ALL = 'all';
    const UNIQUE = 'unique';
    const DUPLICATES = 'duplicates';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'unique', 'duplicates'];
    }
}

final class DataDirection
{
    const ALL = 'all';
    const CREDIT = 'credit';
    const DEBIT = 'debit';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'credit', 'debit'];
    }
}

final class DataEmailType
{
    const INTERNET = 'internet';
    const WORK = 'work';
    const HOME = 'home';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['internet', 'work', 'home'];
    }
}

final class DataEmptyValues
{
    const KEEP = 'keep';
    const DROP = 'drop';
    const FILL = 'fill';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'drop', 'fill'];
    }
}

final class DataFilter
{
    const ALL = 'all';
    const VALID = 'valid';
    const INVALID = 'invalid';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'valid', 'invalid'];
    }
}

final class DataFromCrs
{
    const V_4326 = '4326';
    const V_3857 = '3857';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['4326', '3857'];
    }
}

final class DataFuzzyMatchOutput
{
    const MATCHES = 'matches';
    const ALL_LEFT = 'all-left';
    const UNMATCHED_LEFT = 'unmatched-left';
    const UNMATCHED_RIGHT = 'unmatched-right';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['matches', 'all-left', 'unmatched-left', 'unmatched-right'];
    }
}

final class DataFuzzyMatchTo
{
    const CSV = 'csv';
    const TSV = 'tsv';
    const XLSX = 'xlsx';
    const JSON = 'json';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['csv', 'tsv', 'xlsx', 'json'];
    }
}

final class DataGeoTo
{
    const GEOJSON = 'geojson';
    const KML = 'kml';
    const GPX = 'gpx';
    const CSV = 'csv';
    const WKT = 'wkt';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['geojson', 'kml', 'gpx', 'csv', 'wkt'];
    }
}

final class DataHeaders
{
    const KEEP = 'keep';
    const TRIM = 'trim';
    const SNAKE = 'snake';
    const LOWER = 'lower';
    const UPPER = 'upper';
    const TITLE = 'title';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'trim', 'snake', 'lower', 'upper', 'title'];
    }
}

final class DataJoinType
{
    const INNER = 'inner';
    const LEFT = 'left';
    const RIGHT = 'right';
    const OUTER = 'outer';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['inner', 'left', 'right', 'outer'];
    }
}

final class DataLocalizationFrom
{
    const AUTO = 'auto';
    const TABLE = 'table';
    const JSON = 'json';
    const ARB = 'arb';
    const PO = 'po';
    const XLIFF = 'xliff';
    const ANDROID = 'android';
    const STRINGS = 'strings';
    const PROPERTIES = 'properties';
    const YAML = 'yaml';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'table', 'json', 'arb', 'po', 'xliff', 'android', 'strings', 'properties', 'yaml'];
    }
}

final class DataLocalizationTo
{
    const TABLE = 'table';
    const JSON = 'json';
    const ARB = 'arb';
    const PO = 'po';
    const XLIFF = 'xliff';
    const ANDROID = 'android';
    const STRINGS = 'strings';
    const PROPERTIES = 'properties';
    const YAML = 'yaml';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['table', 'json', 'arb', 'po', 'xliff', 'android', 'strings', 'properties', 'yaml'];
    }
}

final class DataLogsFormat
{
    const AUTO = 'auto';
    const ACCESS = 'access';
    const SYSLOG = 'syslog';
    const JSON = 'json';
    const LOGFMT = 'logfmt';
    const CUSTOM = 'custom';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'access', 'syslog', 'json', 'logfmt', 'custom'];
    }
}

final class DataLogsSort
{
    const FILE = 'file';
    const TIME = 'time';
    const TIME_DESC = 'time_desc';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['file', 'time', 'time_desc'];
    }
}

final class DataMergeMode
{
    const APPEND = 'append';
    const JOIN = 'join';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['append', 'join'];
    }
}

final class DataNameBy
{
    const SHEET = 'sheet';
    const FILE_SHEET = 'file-sheet';
    const INDEX = 'index';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sheet', 'file-sheet', 'index'];
    }
}

final class DataNameOrder
{
    const FIRST_LAST = 'first_last';
    const LAST_FIRST = 'last_first';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['first_last', 'last_first'];
    }
}

final class DataOp
{
    const SELECT = 'select';
    const DROP = 'drop';
    const RENAME = 'rename';
    const FILTER = 'filter';
    const SORT = 'sort';
    const LIMIT = 'limit';
    const OFFSET = 'offset';
    const SET = 'set';
    const CAST = 'cast';
    const DEDUPE = 'dedupe';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['select', 'drop', 'rename', 'filter', 'sort', 'limit', 'offset', 'set', 'cast', 'dedupe'];
    }
}

final class DataOutliersMethod
{
    const ZSCORE = 'zscore';
    const MAD = 'mad';
    const IQR = 'iqr';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['zscore', 'mad', 'iqr'];
    }
}

final class DataOutliersOutput
{
    const ANNOTATE = 'annotate';
    const OUTLIERS = 'outliers';
    const SUMMARY = 'summary';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['annotate', 'outliers', 'summary'];
    }
}

final class DataPathQueryMode
{
    const ALL = 'all';
    const FIRST = 'first';
    const LAST = 'last';
    const COUNT = 'count';
    const EXISTS = 'exists';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'first', 'last', 'count', 'exists'];
    }
}

final class DataPathQuerySort
{
    const ASC = 'asc';
    const DESC = 'desc';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['asc', 'desc'];
    }
}

final class DataPhoneType
{
    const CELL = 'cell';
    const WORK = 'work';
    const HOME = 'home';
    const VOICE = 'voice';
    const FAX = 'fax';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['cell', 'work', 'home', 'voice', 'fax'];
    }
}

final class DataQuoteStyle
{
    const QUOTED = 'quoted';
    const PLAIN = 'plain';
    const AUTO = 'auto';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['quoted', 'plain', 'auto'];
    }
}

final class DataRepairJsonOutput
{
    const JSON = 'json';
    const NDJSON = 'ndjson';
    const COMPACT = 'compact';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['json', 'ndjson', 'compact'];
    }
}

final class DataRequire
{
    const ALL = 'all';
    const ANY = 'any';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'any'];
    }
}

final class DataReshapeOperation
{
    const UNPIVOT = 'unpivot';
    const PIVOT = 'pivot';
    const TRANSPOSE = 'transpose';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['unpivot', 'pivot', 'transpose'];
    }
}

final class DataSheetNames
{
    const AUTO = 'auto';
    const SHEET = 'sheet';
    const FILE = 'file';
    const FILE_SHEET = 'file-sheet';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'sheet', 'file', 'file-sheet'];
    }
}

final class DataSide
{
    const BOTH = 'both';
    const HIGH = 'high';
    const LOW = 'low';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['both', 'high', 'low'];
    }
}

final class DataTableFormat
{
    const CSV = 'csv';
    const TSV = 'tsv';
    const XLSX = 'xlsx';
    const JSON = 'json';
    const NDJSON = 'ndjson';
    const MD = 'md';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['csv', 'tsv', 'xlsx', 'json', 'ndjson', 'md', 'html'];
    }
}

final class DataTableTo
{
    const CSV = 'csv';
    const TSV = 'tsv';
    const XLSX = 'xlsx';
    const JSON = 'json';
    const NDJSON = 'ndjson';
    const MD = 'md';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['csv', 'tsv', 'xlsx', 'json', 'ndjson', 'md', 'html'];
    }
}

final class DataTarget
{
    const AUTO = 'auto';
    const ROWS = 'rows';
    const DOCUMENT = 'document';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'rows', 'document'];
    }
}

final class DataTemplate
{
    const CUSTOMERS = 'customers';
    const ORDERS = 'orders';
    const PRODUCTS = 'products';
    const EMPLOYEES = 'employees';
    const TRANSACTIONS = 'transactions';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['customers', 'orders', 'products', 'employees', 'transactions'];
    }
}

final class DataTextCase
{
    const KEEP = 'keep';
    const LOWER = 'lower';
    const UPPER = 'upper';
    const TITLE = 'title';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'lower', 'upper', 'title'];
    }
}

final class DataTheme
{
    const BLUE = 'blue';
    const GREEN = 'green';
    const RED = 'red';
    const PURPLE = 'purple';
    const ORANGE = 'orange';
    const TEAL = 'teal';
    const DARK = 'dark';
    const MONO = 'mono';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['blue', 'green', 'red', 'purple', 'orange', 'teal', 'dark', 'mono'];
    }
}

final class DataTo
{
    const XLSX = 'xlsx';
    const ODS = 'ods';
    const MD = 'md';
    const HTML = 'html';
    const XLS = 'xls';
    const CSV = 'csv';
    const JSON = 'json';
    const XML = 'xml';
    const TSV = 'tsv';
    const NDJSON = 'ndjson';
    const YAML = 'yaml';
    const TOML = 'toml';
    const SQL = 'sql';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['xlsx', 'ods', 'md', 'html', 'xls', 'csv', 'json', 'xml', 'tsv', 'ndjson', 'yaml', 'toml', 'sql'];
    }
}

final class DataToCrs
{
    const V_4326 = '4326';
    const V_3857 = '3857';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['4326', '3857'];
    }
}

final class DataTrend
{
    const NONE = 'none';
    const LINEAR = 'linear';
    const MOVING_AVERAGE = 'moving_average';
    const EXPONENTIAL = 'exponential';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'linear', 'moving_average', 'exponential'];
    }
}

final class DataVersion
{
    const V_3_0 = '3.0';
    const V_4_0 = '4.0';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['3.0', '4.0'];
    }
}

final class DataWorkbooksFormat
{
    const XLSX = 'xlsx';
    const CSV = 'csv';
    const TSV = 'tsv';
    const JSON = 'json';
    const NDJSON = 'ndjson';
    const MD = 'md';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['xlsx', 'csv', 'tsv', 'json', 'ndjson', 'md', 'html'];
    }
}

final class DataWorkbooksMode
{
    const SHEETS = 'sheets';
    const APPEND = 'append';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sheets', 'append'];
    }
}

final class DataWorkbooksOperation
{
    const SPLIT = 'split';
    const COMBINE = 'combine';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['split', 'combine'];
    }
}

final class DataWorkbooksTo
{
    const XLSX = 'xlsx';
    const CSV = 'csv';
    const JSON = 'json';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['xlsx', 'csv', 'json'];
    }
}

final class DiagramOutput
{
    const SVG = 'svg';
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';
    const AVIF = 'avif';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['svg', 'png', 'jpeg', 'webp', 'avif'];
    }
}

final class Direction
{
    const AUTO = 'auto';
    const LTR = 'ltr';
    const RTL = 'rtl';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'ltr', 'rtl'];
    }
}

final class Direction2
{
    const LTR = 'ltr';
    const RTL = 'rtl';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['ltr', 'rtl'];
    }
}

final class DocumentsAccessibilityLevel
{
    const A = 'A';
    const AA = 'AA';
    const AAA = 'AAA';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['A', 'AA', 'AAA'];
    }
}

final class DocumentsBullet
{
    const EMPTY = '-';
    const EMPTY_2 = '*';
    const EMPTY_3 = '+';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['-', '*', '+'];
    }
}

final class DocumentsCaptionPosition
{
    const BELOW = 'below';
    const OVERLAY = 'overlay';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['below', 'overlay'];
    }
}

final class DocumentsChanges
{
    const ACCEPT = 'accept';
    const REJECT = 'reject';
    const KEEP = 'keep';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['accept', 'reject', 'keep'];
    }
}

final class DocumentsCharset
{
    const UTF_8 = 'utf-8';
    const UTF_16LE = 'utf-16le';
    const UTF_16BE = 'utf-16be';
    const LATIN1 = 'latin1';
    const ASCII = 'ascii';
    const WINDOWS_1252 = 'windows-1252';
    const WINDOWS_1251 = 'windows-1251';
    const ISO_8859_2 = 'iso-8859-2';
    const ISO_8859_15 = 'iso-8859-15';
    const SHIFT_JIS = 'shift_jis';
    const GBK = 'gbk';
    const BIG5 = 'big5';
    const EUC_KR = 'euc-kr';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['utf-8', 'utf-16le', 'utf-16be', 'latin1', 'ascii', 'windows-1252', 'windows-1251', 'iso-8859-2', 'iso-8859-15', 'shift_jis', 'gbk', 'big5', 'euc-kr'];
    }
}

final class DocumentsCitationsOutput
{
    const TEXT = 'text';
    const HTML = 'html';
    const MARKDOWN = 'markdown';
    const BIBTEX = 'bibtex';
    const RIS = 'ris';
    const CSL_JSON = 'csl-json';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'html', 'markdown', 'bibtex', 'ris', 'csl-json'];
    }
}

final class DocumentsCitationsSort
{
    const ALPHABETICAL = 'alphabetical';
    const GIVEN = 'given';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['alphabetical', 'given'];
    }
}

final class DocumentsCleanHtmlMode
{
    const SANITIZE = 'sanitize';
    const ARTICLE = 'article';
    const TEXT = 'text';
    const MARKDOWN = 'markdown';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sanitize', 'article', 'text', 'markdown'];
    }
}

final class DocumentsCompareLevel
{
    const WORD = 'word';
    const PARAGRAPH = 'paragraph';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['word', 'paragraph'];
    }
}

final class DocumentsCompression
{
    const DEFLATE = 'deflate';
    const STORE = 'store';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['deflate', 'store'];
    }
}

final class DocumentsConvertTo
{
    const JPEG = 'jpeg';
    const PNG = 'png';
    const SVG = 'svg';
    const PDF = 'pdf';
    const PDFA = 'pdfa';
    const DOCX = 'docx';
    const XLSX = 'xlsx';
    const PPTX = 'pptx';
    const ODT = 'odt';
    const ODS = 'ods';
    const ODP = 'odp';
    const RTF = 'rtf';
    const EPUB = 'epub';
    const TXT = 'txt';
    const MD = 'md';
    const HTML = 'html';
    const DOC = 'doc';
    const XLS = 'xls';
    const PPT = 'ppt';
    const PPS = 'pps';
    const PPSX = 'ppsx';
    const CSV = 'csv';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['jpeg', 'png', 'svg', 'pdf', 'pdfa', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'rtf', 'epub', 'txt', 'md', 'html', 'doc', 'xls', 'ppt', 'pps', 'ppsx', 'csv'];
    }
}

final class DocumentsDir
{
    const AUTO = 'auto';
    const LTR = 'ltr';
    const RTL = 'rtl';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'ltr', 'rtl'];
    }
}

final class DocumentsEbookFormat
{
    const AUTO = 'auto';
    const MARKDOWN = 'markdown';
    const HTML = 'html';
    const TEXT = 'text';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'markdown', 'html', 'text'];
    }
}

final class DocumentsEinvoiceCreateOutput
{
    const XML = 'xml';
    const PDF = 'pdf';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['xml', 'pdf'];
    }
}

final class DocumentsEinvoiceCreateTemplate
{
    const CLASSIC = 'classic';
    const MODERN = 'modern';
    const MINIMAL = 'minimal';
    const BOLD = 'bold';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['classic', 'modern', 'minimal', 'bold'];
    }
}

final class DocumentsEinvoiceCreateType
{
    const INVOICE = 'invoice';
    const CREDIT_NOTE = 'credit_note';
    const CORRECTED = 'corrected';
    const PREPAYMENT = 'prepayment';
    const DEBIT_NOTE = 'debit_note';
    const SELF_BILLED = 'self_billed';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['invoice', 'credit_note', 'corrected', 'prepayment', 'debit_note', 'self_billed'];
    }
}

final class DocumentsEmailHtmlFont
{
    const SANS = 'sans';
    const SERIF = 'serif';
    const SYSTEM = 'system';
    const MONO = 'mono';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sans', 'serif', 'system', 'mono'];
    }
}

final class DocumentsEmailHtmlType
{
    const HEADING = 'heading';
    const TEXT = 'text';
    const BUTTON = 'button';
    const IMAGE = 'image';
    const DIVIDER = 'divider';
    const SPACER = 'spacer';
    const LIST = 'list';
    const QUOTE = 'quote';
    const COLUMNS = 'columns';
    const SOCIAL = 'social';
    const FOOTER = 'footer';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['heading', 'text', 'button', 'image', 'divider', 'spacer', 'list', 'quote', 'columns', 'social', 'footer', 'html'];
    }
}

final class DocumentsEncodeAction
{
    const ENCODE = 'encode';
    const DECODE = 'decode';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['encode', 'decode'];
    }
}

final class DocumentsEncoding
{
    const HEX = 'hex';
    const BASE64 = 'base64';
    const BASE64URL = 'base64url';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['hex', 'base64', 'base64url'];
    }
}

final class DocumentsEncryption
{
    const AES256 = 'aes256';
    const AES192 = 'aes192';
    const AES128 = 'aes128';
    const ZIPCRYPTO = 'zipcrypto';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['aes256', 'aes192', 'aes128', 'zipcrypto'];
    }
}

final class DocumentsExtract
{
    const TEXT = 'text';
    const HTML = 'html';
    const OUTER_HTML = 'outer_html';
    const ATTRIBUTE = 'attribute';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'html', 'outer_html', 'attribute'];
    }
}

final class DocumentsFeedKind
{
    const AUTO = 'auto';
    const RSS = 'rss';
    const ATOM = 'atom';
    const JSON = 'json';
    const SITEMAP = 'sitemap';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'rss', 'atom', 'json', 'sitemap'];
    }
}

final class DocumentsFeedOutput
{
    const JSON = 'json';
    const CSV = 'csv';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['json', 'csv'];
    }
}

final class DocumentsFeedSort
{
    const SOURCE = 'source';
    const NEWEST = 'newest';
    const OLDEST = 'oldest';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['source', 'newest', 'oldest'];
    }
}

final class DocumentsFont
{
    const SERIF = 'serif';
    const SANS = 'sans';
    const MONO = 'mono';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['serif', 'sans', 'mono'];
    }
}

final class DocumentsFontTo
{
    const WOFF2 = 'woff2';
    const WOFF = 'woff';
    const SFNT = 'sfnt';
    const INFO = 'info';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['woff2', 'woff', 'sfnt', 'info'];
    }
}

final class DocumentsFormat
{
    const PDF = 'pdf';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['pdf', 'html'];
    }
}

final class DocumentsFormatCodeAction
{
    const BEAUTIFY = 'beautify';
    const MINIFY = 'minify';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['beautify', 'minify'];
    }
}

final class DocumentsFormatCodeLanguage
{
    const JSON = 'json';
    const CSS = 'css';
    const HTML = 'html';
    const XML = 'xml';
    const SQL = 'sql';
    const JAVASCRIPT = 'javascript';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['json', 'css', 'html', 'xml', 'sql', 'javascript'];
    }
}

final class DocumentsFrom
{
    const AUTO = 'auto';
    const SRT = 'srt';
    const VTT = 'vtt';
    const ASS = 'ass';
    const SBV = 'sbv';
    const LRC = 'lrc';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'srt', 'vtt', 'ass', 'sbv', 'lrc'];
    }
}

final class DocumentsFromScanTo
{
    const DOCX = 'docx';
    const ODT = 'odt';
    const PDF = 'pdf';
    const HTML = 'html';
    const MD = 'md';
    const TXT = 'txt';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['docx', 'odt', 'pdf', 'html', 'md', 'txt'];
    }
}

final class DocumentsHeadingStyle
{
    const ATX = 'atx';
    const SETEXT = 'setext';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['atx', 'setext'];
    }
}

final class DocumentsImages
{
    const KEEP = 'keep';
    const ALT = 'alt';
    const REMOVE = 'remove';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'alt', 'remove'];
    }
}

final class DocumentsImportFormat
{
    const AUTO = 'auto';
    const JSON = 'json';
    const BIBTEX = 'bibtex';
    const RIS = 'ris';
    const CSL_JSON = 'csl-json';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'json', 'bibtex', 'ris', 'csl-json'];
    }
}

final class DocumentsInvoiceTemplate
{
    const CLASSIC = 'classic';
    const MODERN = 'modern';
    const MINIMAL = 'minimal';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['classic', 'modern', 'minimal'];
    }
}

final class DocumentsInvoiceType
{
    const INVOICE = 'invoice';
    const RECEIPT = 'receipt';
    const CREDIT_NOTE = 'credit_note';
    const QUOTE = 'quote';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['invoice', 'receipt', 'credit_note', 'quote'];
    }
}

final class DocumentsKeywordCase
{
    const UPPER = 'upper';
    const LOWER = 'lower';
    const KEEP = 'keep';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['upper', 'lower', 'keep'];
    }
}

final class DocumentsLayout
{
    const GRID = 'grid';
    const COMIC = 'comic';
    const SINGLE = 'single';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['grid', 'comic', 'single'];
    }
}

final class DocumentsLinks
{
    const KEEP = 'keep';
    const NOFOLLOW = 'nofollow';
    const TEXT = 'text';
    const REMOVE = 'remove';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'nofollow', 'text', 'remove'];
    }
}

final class DocumentsMailMergeTo
{
    const DOCX = 'docx';
    const ODT = 'odt';
    const PDF = 'pdf';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['docx', 'odt', 'pdf'];
    }
}

final class DocumentsManifest
{
    const NONE = 'none';
    const GNU = 'gnu';
    const BSD = 'bsd';
    const JSON = 'json';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'gnu', 'bsd', 'json'];
    }
}

final class DocumentsMediaKind
{
    const ALL = 'all';
    const IMAGE = 'image';
    const AUDIO = 'audio';
    const VIDEO = 'video';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'image', 'audio', 'video'];
    }
}

final class DocumentsMediaOperation
{
    const LIST = 'list';
    const EXTRACT = 'extract';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['list', 'extract'];
    }
}

final class DocumentsMinImpact
{
    const MINOR = 'minor';
    const MODERATE = 'moderate';
    const SERIOUS = 'serious';
    const CRITICAL = 'critical';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['minor', 'moderate', 'serious', 'critical'];
    }
}

final class DocumentsMissing
{
    const KEEP = 'keep';
    const BLANK = 'blank';
    const ERROR = 'error';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'blank', 'error'];
    }
}

final class DocumentsNames
{
    const ORIGINAL = 'original';
    const NUMBERED = 'numbered';
    const BY_PART = 'by-part';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['original', 'numbered', 'by-part'];
    }
}

final class DocumentsNewline
{
    const KEEP = 'keep';
    const LF = 'lf';
    const CRLF = 'crlf';
    const CR = 'cr';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'lf', 'crlf', 'cr'];
    }
}

final class DocumentsNormalize
{
    const NONE = 'none';
    const NFC = 'NFC';
    const NFD = 'NFD';
    const NFKC = 'NFKC';
    const NFKD = 'NFKD';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'NFC', 'NFD', 'NFKC', 'NFKD'];
    }
}

final class DocumentsOnInvalid
{
    const REPLACE = 'replace';
    const SKIP = 'skip';
    const ERROR = 'error';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['replace', 'skip', 'error'];
    }
}

final class DocumentsOutlineOutput
{
    const JSON = 'json';
    const MARKDOWN = 'markdown';
    const TEXT = 'text';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['json', 'markdown', 'text'];
    }
}

final class DocumentsPageProgression
{
    const AUTO = 'auto';
    const LTR = 'ltr';
    const RTL = 'rtl';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'ltr', 'rtl'];
    }
}

final class DocumentsPageSize
{
    const A4 = 'a4';
    const A5 = 'a5';
    const LETTER = 'letter';
    const SQUARE = 'square';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a4', 'a5', 'letter', 'square'];
    }
}

final class DocumentsPdfaLevel
{
    const V_1B = '1b';
    const V_2B = '2b';
    const V_3B = '3b';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['1b', '2b', '3b'];
    }
}

final class DocumentsProfile
{
    const EN16931 = 'en16931';
    const PEPPOL = 'peppol';
    const XRECHNUNG = 'xrechnung';
    const FACTURX_MINIMUM = 'facturx-minimum';
    const FACTURX_BASICWL = 'facturx-basicwl';
    const FACTURX_BASIC = 'facturx-basic';
    const FACTURX_EN16931 = 'facturx-en16931';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['en16931', 'peppol', 'xrechnung', 'facturx-minimum', 'facturx-basicwl', 'facturx-basic', 'facturx-en16931'];
    }
}

final class DocumentsProtectOperation
{
    const STATUS = 'status';
    const ENCRYPT = 'encrypt';
    const DECRYPT = 'decrypt';
    const RESTRICT = 'restrict';
    const UNRESTRICT = 'unrestrict';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['status', 'encrypt', 'decrypt', 'restrict', 'unrestrict'];
    }
}

final class DocumentsRules
{
    const EN16931 = 'en16931';
    const PEPPOL = 'peppol';
    const XRECHNUNG = 'xrechnung';
    const BASIC = 'basic';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['en16931', 'peppol', 'xrechnung', 'basic'];
    }
}

final class DocumentsScheme
{
    const BASE64 = 'base64';
    const BASE64URL = 'base64url';
    const HEX = 'hex';
    const URL = 'url';
    const HTML = 'html';
    const PUNYCODE = 'punycode';
    const QUOTED_PRINTABLE = 'quoted-printable';
    const BINARY = 'binary';
    const ASCII85 = 'ascii85';
    const ROT13 = 'rot13';
    const UNICODE = 'unicode';
    const MORSE = 'morse';
    const JWT = 'jwt';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['base64', 'base64url', 'hex', 'url', 'html', 'punycode', 'quoted-printable', 'binary', 'ascii85', 'rot13', 'unicode', 'morse', 'jwt'];
    }
}

final class DocumentsScrapeOutput
{
    const JSON = 'json';
    const CSV = 'csv';
    const TEXT = 'text';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['json', 'csv', 'text'];
    }
}

final class DocumentsSize
{
    const V_16_9 = '16:9';
    const V_4_3 = '4:3';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['16:9', '4:3'];
    }
}

final class DocumentsSplit
{
    const AUTO = 'auto';
    const RULE = 'rule';
    const HEADINGS = 'headings';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'rule', 'headings'];
    }
}

final class DocumentsSplitOn
{
    const H1 = 'h1';
    const H2 = 'h2';
    const H3 = 'h3';
    const FILE = 'file';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['h1', 'h2', 'h3', 'file', 'none'];
    }
}

final class DocumentsStyle
{
    const APA = 'apa';
    const MLA = 'mla';
    const CHICAGO = 'chicago';
    const HARVARD = 'harvard';
    const IEEE = 'ieee';
    const VANCOUVER = 'vancouver';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['apa', 'mla', 'chicago', 'harvard', 'ieee', 'vancouver'];
    }
}

final class DocumentsSubtitlesTo
{
    const SRT = 'srt';
    const VTT = 'vtt';
    const ASS = 'ass';
    const SBV = 'sbv';
    const LRC = 'lrc';
    const TXT = 'txt';
    const JSON = 'json';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['srt', 'vtt', 'ass', 'sbv', 'lrc', 'txt', 'json'];
    }
}

final class DocumentsSyntax
{
    const UBL = 'ubl';
    const CII = 'cii';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['ubl', 'cii'];
    }
}

final class DocumentsTextDiffMode
{
    const LINE = 'line';
    const WORD = 'word';
    const CHAR = 'char';
    const SENTENCE = 'sentence';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['line', 'word', 'char', 'sentence'];
    }
}

final class DocumentsTextFormat
{
    const TXT = 'txt';
    const MD = 'md';
    const JSON = 'json';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['txt', 'md', 'json'];
    }
}

final class DocumentsTextOutput
{
    const INLINE = 'inline';
    const URL = 'url';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['inline', 'url'];
    }
}

final class DocumentsTheme
{
    const LIGHT = 'light';
    const DARK = 'dark';
    const OCEAN = 'ocean';
    const SUNSET = 'sunset';
    const PAPER = 'paper';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['light', 'dark', 'ocean', 'sunset', 'paper'];
    }
}

final class DocumentsUrlMode
{
    const COMPONENT = 'component';
    const URI = 'uri';
    const FORM = 'form';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['component', 'uri', 'form'];
    }
}

final class DocumentsWordCountLanguage
{
    const EN = 'en';
    const DE = 'de';
    const ES = 'es';
    const FR = 'fr';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['en', 'de', 'es', 'fr'];
    }
}

final class FilesCategory
{
    const IMAGE = 'image';
    const PDF = 'pdf';
    const RENDER = 'render';
    const OTHER = 'other';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['image', 'pdf', 'render', 'other'];
    }
}

final class FilesSort
{
    const CREATED_AT_DESC = 'created_at_desc';
    const CREATED_AT_ASC = 'created_at_asc';
    const SIZE_DESC = 'size_desc';
    const SIZE_ASC = 'size_asc';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['created_at_desc', 'created_at_asc', 'size_desc', 'size_asc'];
    }
}

final class FilesStatus
{
    const AVAILABLE = 'available';
    const EXPIRED = 'expired';
    const ALL = 'all';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['available', 'expired', 'all'];
    }
}

final class Fit
{
    const COVER = 'cover';
    const CONTAIN = 'contain';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['cover', 'contain'];
    }
}

final class FlipAxis
{
    const HORIZONTAL = 'horizontal';
    const VERTICAL = 'vertical';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['horizontal', 'vertical'];
    }
}

final class Font
{
    const SANS = 'sans';
    const SERIF = 'serif';
    const MONO = 'mono';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sans', 'serif', 'mono'];
    }
}

final class Format
{
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'jpeg', 'webp'];
    }
}

final class ImageFormat
{
    const JPEG = 'jpeg';
    const PNG = 'png';
    const WEBP = 'webp';
    const AVIF = 'avif';
    const GIF = 'gif';
    const TIFF = 'tiff';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['jpeg', 'png', 'webp', 'avif', 'gif', 'tiff'];
    }
}

final class ImageGravity
{
    const CENTER = 'center';
    const NORTH = 'north';
    const NORTHEAST = 'northeast';
    const EAST = 'east';
    const SOUTHEAST = 'southeast';
    const SOUTH = 'south';
    const SOUTHWEST = 'southwest';
    const WEST = 'west';
    const NORTHWEST = 'northwest';
    const ENTROPY = 'entropy';
    const ATTENTION = 'attention';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['center', 'north', 'northeast', 'east', 'southeast', 'south', 'southwest', 'west', 'northwest', 'entropy', 'attention'];
    }
}

final class ImagesAlign
{
    const CENTER = 'center';
    const LEFT = 'left';
    const RIGHT = 'right';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['center', 'left', 'right'];
    }
}

final class ImagesAnimateFormat
{
    const GIF = 'gif';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['gif'];
    }
}

final class ImagesAvatarShape
{
    const SQUARE = 'square';
    const ROUNDED = 'rounded';
    const CIRCLE = 'circle';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['square', 'rounded', 'circle'];
    }
}

final class ImagesAvatarStyle
{
    const INITIALS = 'initials';
    const IDENTICON = 'identicon';
    const GRADIENT = 'gradient';
    const PIXEL = 'pixel';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['initials', 'identicon', 'gradient', 'pixel'];
    }
}

final class ImagesBeautifyFrame
{
    const NONE = 'none';
    const MACOS = 'macos';
    const WINDOWS = 'windows';
    const BROWSER = 'browser';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'macos', 'windows', 'browser'];
    }
}

final class ImagesBlendFit
{
    const COVER = 'cover';
    const CONTAIN = 'contain';
    const FILL = 'fill';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['cover', 'contain', 'fill'];
    }
}

final class ImagesBlendGravity
{
    const CENTER = 'center';
    const NORTH = 'north';
    const NORTHEAST = 'northeast';
    const EAST = 'east';
    const SOUTHEAST = 'southeast';
    const SOUTH = 'south';
    const SOUTHWEST = 'southwest';
    const WEST = 'west';
    const NORTHWEST = 'northwest';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['center', 'north', 'northeast', 'east', 'southeast', 'south', 'southwest', 'west', 'northwest'];
    }
}

final class ImagesBlendMode
{
    const CLEAR = 'clear';
    const SOURCE = 'source';
    const OVER = 'over';
    const IN = 'in';
    const OUT = 'out';
    const ATOP = 'atop';
    const DEST = 'dest';
    const DEST_OVER = 'dest-over';
    const DEST_IN = 'dest-in';
    const DEST_OUT = 'dest-out';
    const DEST_ATOP = 'dest-atop';
    const XOR = 'xor';
    const ADD = 'add';
    const SATURATE = 'saturate';
    const MULTIPLY = 'multiply';
    const SCREEN = 'screen';
    const OVERLAY = 'overlay';
    const DARKEN = 'darken';
    const LIGHTEN = 'lighten';
    const COLOR_DODGE = 'color-dodge';
    const COLOR_BURN = 'color-burn';
    const HARD_LIGHT = 'hard-light';
    const SOFT_LIGHT = 'soft-light';
    const DIFFERENCE = 'difference';
    const EXCLUSION = 'exclusion';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['clear', 'source', 'over', 'in', 'out', 'atop', 'dest', 'dest-over', 'dest-in', 'dest-out', 'dest-atop', 'xor', 'add', 'saturate', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'color-dodge', 'color-burn', 'hard-light', 'soft-light', 'difference', 'exclusion'];
    }
}

final class ImagesBlurRegionsMode
{
    const BLUR = 'blur';
    const PIXELATE = 'pixelate';
    const COVER = 'cover';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['blur', 'pixelate', 'cover'];
    }
}

final class ImagesBlurRegionsShape
{
    const RECTANGLE = 'rectangle';
    const ELLIPSE = 'ellipse';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['rectangle', 'ellipse'];
    }
}

final class ImagesBlurRegionsUnit
{
    const PX = 'px';
    const PERCENT = 'percent';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['px', 'percent'];
    }
}

final class ImagesBody
{
    const SQUARE = 'square';
    const ROUNDED = 'rounded';
    const DOTS = 'dots';
    const DIAMOND = 'diamond';
    const STAR = 'star';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['square', 'rounded', 'dots', 'diamond', 'star'];
    }
}

final class ImagesChannelExtract
{
    const RED = 'red';
    const GREEN = 'green';
    const BLUE = 'blue';
    const ALPHA = 'alpha';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['red', 'green', 'blue', 'alpha'];
    }
}

final class ImagesChecksItem
{
    const COLORS = 'colors';
    const PALETTE = 'palette';
    const HASH = 'hash';
    const SIMILARITY = 'similarity';
    const TRANSPARENCY = 'transparency';
    const QUALITY = 'quality';
    const EFFICIENCY = 'efficiency';
    const DIMENSIONS = 'dimensions';
    const ASPECTRATIO = 'aspectratio';
    const FORMAT = 'format';
    const ANIMATION = 'animation';
    const METADATASUMMARY = 'metadatasummary';
    const OPTIMIZATION = 'optimization';
    const STATS = 'stats';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['colors', 'palette', 'hash', 'similarity', 'transparency', 'quality', 'efficiency', 'dimensions', 'aspectratio', 'format', 'animation', 'metadatasummary', 'optimization', 'stats'];
    }
}

final class ImagesChromaSubsampling
{
    const V_4_4_4 = '4:4:4';
    const V_4_2_0 = '4:2:0';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['4:4:4', '4:2:0'];
    }
}

final class ImagesCollageLayout
{
    const GRID = 'grid';
    const ROW = 'row';
    const COLUMN = 'column';
    const MASONRY = 'masonry';
    const MOSAIC = 'mosaic';
    const POLAROID = 'polaroid';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['grid', 'row', 'column', 'masonry', 'mosaic', 'polaroid'];
    }
}

final class ImagesColorBlindnessLayout
{
    const SINGLE = 'single';
    const SIDE_BY_SIDE = 'side-by-side';
    const ALL = 'all';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['single', 'side-by-side', 'all'];
    }
}

final class ImagesColorBlindnessType
{
    const PROTANOPIA = 'protanopia';
    const DEUTERANOPIA = 'deuteranopia';
    const TRITANOPIA = 'tritanopia';
    const ACHROMATOPSIA = 'achromatopsia';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['protanopia', 'deuteranopia', 'tritanopia', 'achromatopsia'];
    }
}

final class ImagesColorspace
{
    const SRGB = 'srgb';
    const GRAYSCALE = 'grayscale';
    const CMYK = 'cmyk';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['srgb', 'grayscale', 'cmyk'];
    }
}

final class ImagesCompositeGradient
{
    const LINEAR = 'linear';
    const RADIAL = 'radial';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['linear', 'radial'];
    }
}

final class ImagesCompositeType
{
    const IMAGE = 'image';
    const TEXT = 'text';
    const COLOR = 'color';
    const GRADIENT = 'gradient';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['image', 'text', 'color', 'gradient'];
    }
}

final class ImagesCutBackground
{
    const AUTO = 'auto';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'none'];
    }
}

final class ImagesDates
{
    const ISO = 'iso';
    const RAW = 'raw';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['iso', 'raw'];
    }
}

final class ImagesDevice
{
    const PHONE = 'phone';
    const TABLET = 'tablet';
    const LAPTOP = 'laptop';
    const BROWSER = 'browser';
    const MONITOR = 'monitor';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['phone', 'tablet', 'laptop', 'browser', 'monitor'];
    }
}

final class ImagesDisplay
{
    const STANDALONE = 'standalone';
    const MINIMAL_UI = 'minimal-ui';
    const FULLSCREEN = 'fullscreen';
    const BROWSER = 'browser';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['standalone', 'minimal-ui', 'fullscreen', 'browser'];
    }
}

final class ImagesEditAnimationFormat
{
    const GIF = 'gif';
    const WEBP = 'webp';
    const APNG = 'apng';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['gif', 'webp', 'apng'];
    }
}

final class ImagesEmbedFormat
{
    const JPEG = 'jpeg';
    const JPG = 'jpg';
    const PNG = 'png';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['jpeg', 'jpg', 'png'];
    }
}

final class ImagesErrorCorrection
{
    const L = 'L';
    const M = 'M';
    const Q = 'Q';
    const H = 'H';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['L', 'M', 'Q', 'H'];
    }
}

final class ImagesEyeBall
{
    const SQUARE = 'square';
    const ROUNDED = 'rounded';
    const CIRCLE = 'circle';
    const DIAMOND = 'diamond';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['square', 'rounded', 'circle', 'diamond'];
    }
}

final class ImagesEyeFrame
{
    const SQUARE = 'square';
    const ROUNDED = 'rounded';
    const CIRCLE = 'circle';
    const LEAF = 'leaf';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['square', 'rounded', 'circle', 'leaf'];
    }
}

final class ImagesFileType
{
    const PNG = 'png';
    const SVG = 'svg';
    const PDF = 'pdf';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'svg', 'pdf'];
    }
}

final class ImagesFilter
{
    const SEPIA = 'sepia';
    const VINTAGE = 'vintage';
    const DUOTONE = 'duotone';
    const POSTERIZE = 'posterize';
    const PIXELATE = 'pixelate';
    const HALFTONE = 'halftone';
    const SKETCH = 'sketch';
    const VIGNETTE = 'vignette';
    const GRAIN = 'grain';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sepia', 'vintage', 'duotone', 'posterize', 'pixelate', 'halftone', 'sketch', 'vignette', 'grain'];
    }
}

final class ImagesFlip
{
    const NONE = 'none';
    const HORIZONTAL = 'horizontal';
    const VERTICAL = 'vertical';
    const BOTH = 'both';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'horizontal', 'vertical', 'both'];
    }
}

final class ImagesFocus
{
    const AUTO = 'auto';
    const ELLIPSE = 'ellipse';
    const RECTANGLE = 'rectangle';
    const BAND_HORIZONTAL = 'band-horizontal';
    const BAND_VERTICAL = 'band-vertical';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'ellipse', 'rectangle', 'band-horizontal', 'band-vertical'];
    }
}

final class ImagesFont
{
    const IMPACT = 'impact';
    const SANS = 'sans';
    const SERIF = 'serif';
    const MONO = 'mono';
    const COMIC = 'comic';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['impact', 'sans', 'serif', 'mono', 'comic'];
    }
}

final class ImagesHashType
{
    const PHASH = 'phash';
    const MD5 = 'md5';
    const SHA1 = 'sha1';
    const SHA256 = 'sha256';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['phash', 'md5', 'sha1', 'sha256'];
    }
}

final class ImagesIccProfile
{
    const SRGB = 'srgb';
    const P3 = 'p3';
    const CMYK = 'cmyk';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['srgb', 'p3', 'cmyk'];
    }
}

final class ImagesInterpolator
{
    const NEAREST = 'nearest';
    const BILINEAR = 'bilinear';
    const BICUBIC = 'bicubic';
    const LOCALLYBOUNDEDBICUBIC = 'locallyBoundedBicubic';
    const NOHALO = 'nohalo';
    const VERTEXSPLITQUADRATICBASISSPLINE = 'vertexSplitQuadraticBasisSpline';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['nearest', 'bilinear', 'bicubic', 'locallyBoundedBicubic', 'nohalo', 'vertexSplitQuadraticBasisSpline'];
    }
}

final class ImagesInvisibleWatermarkFormat
{
    const PNG = 'png';
    const JPEG = 'jpeg';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'jpeg'];
    }
}

final class ImagesKernel
{
    const NEAREST = 'nearest';
    const LINEAR = 'linear';
    const CUBIC = 'cubic';
    const MITCHELL = 'mitchell';
    const LANCZOS2 = 'lanczos2';
    const LANCZOS3 = 'lanczos3';
    const MKS2013 = 'mks2013';
    const MKS2021 = 'mks2021';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['nearest', 'linear', 'cubic', 'mitchell', 'lanczos2', 'lanczos3', 'mks2013', 'mks2021'];
    }
}

final class ImagesLabels
{
    const NONE = 'none';
    const FILENAME = 'filename';
    const INDEX = 'index';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'filename', 'index'];
    }
}

final class ImagesLogoShape
{
    const SQUARE = 'square';
    const CIRCLE = 'circle';
    const ROUNDED = 'rounded';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['square', 'circle', 'rounded'];
    }
}

final class ImagesMemeStyle
{
    const OVERLAY = 'overlay';
    const BAR_TOP = 'bar-top';
    const BAR_BOTTOM = 'bar-bottom';
    const BAR_BOTH = 'bar-both';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['overlay', 'bar-top', 'bar-bottom', 'bar-both'];
    }
}

final class ImagesMetadata
{
    const STRIP = 'strip';
    const KEEP = 'keep';
    const SET = 'set';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['strip', 'keep', 'set'];
    }
}

final class ImagesMrzType
{
    const AUTO = 'auto';
    const TD1 = 'td1';
    const TD2 = 'td2';
    const TD3 = 'td3';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'td1', 'td2', 'td3'];
    }
}

final class ImagesOcrOutput
{
    const TEXT = 'text';
    const PDF = 'pdf';
    const JSON = 'json';
    const TSV = 'tsv';
    const HOCR = 'hocr';
    const ALTO = 'alto';
    const CSV = 'csv';
    const XLSX = 'xlsx';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'pdf', 'json', 'tsv', 'hocr', 'alto', 'csv', 'xlsx'];
    }
}

final class ImagesOp
{
    const AUTOORIENT = 'autoOrient';
    const CROP = 'crop';
    const RESIZE = 'resize';
    const ROTATE = 'rotate';
    const FLIP = 'flip';
    const ENHANCE = 'enhance';
    const BACKGROUND = 'background';
    const PADDING = 'padding';
    const BORDER = 'border';
    const WATERMARK = 'watermark';
    const OPTIMIZE = 'optimize';
    const TRIM = 'trim';
    const COLORSPACE = 'colorSpace';
    const CONVOLVE = 'convolve';
    const AFFINE = 'affine';
    const CHANNELEXTRACT = 'channelExtract';
    const NOISE = 'noise';
    const VIGNETTE = 'vignette';
    const PIXELATE = 'pixelate';
    const POSTERIZE = 'posterize';
    const DUOTONE = 'duotone';
    const EMBOSS = 'emboss';
    const EDGEDETECT = 'edgeDetect';
    const TILE = 'tile';
    const SLICE = 'slice';
    const GRID = 'grid';
    const CONTACTSHEET = 'contactSheet';
    const SPRITESHEET = 'spriteSheet';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['autoOrient', 'crop', 'resize', 'rotate', 'flip', 'enhance', 'background', 'padding', 'border', 'watermark', 'optimize', 'trim', 'colorSpace', 'convolve', 'affine', 'channelExtract', 'noise', 'vignette', 'pixelate', 'posterize', 'duotone', 'emboss', 'edgeDetect', 'tile', 'slice', 'grid', 'contactSheet', 'spriteSheet'];
    }
}

final class ImagesOperation
{
    const EMBED = 'embed';
    const EXTRACT = 'extract';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['embed', 'extract'];
    }
}

final class ImagesOrder
{
    const READING = 'reading';
    const SIZE = 'size';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['reading', 'size'];
    }
}

final class ImagesOutputFormat
{
    const JPEG = 'jpeg';
    const PNG = 'png';
    const WEBP = 'webp';
    const GIF = 'gif';
    const AVIF = 'avif';
    const TIFF = 'tiff';
    const BMP = 'bmp';
    const ICO = 'ico';
    const APNG = 'apng';
    const JXL = 'jxl';
    const JP2 = 'jp2';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['jpeg', 'png', 'webp', 'gif', 'avif', 'tiff', 'bmp', 'ico', 'apng', 'jxl', 'jp2'];
    }
}

final class ImagesPage
{
    const A4 = 'a4';
    const A3 = 'a3';
    const A5 = 'a5';
    const LETTER = 'letter';
    const LEGAL = 'legal';
    const TABLOID = 'tabloid';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a4', 'a3', 'a5', 'letter', 'legal', 'tabloid'];
    }
}

final class ImagesPageSize
{
    const A4 = 'a4';
    const LETTER = 'letter';
    const AUTO = 'auto';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a4', 'letter', 'auto'];
    }
}

final class ImagesPattern
{
    const NONE = 'none';
    const GRID = 'grid';
    const DIAGONAL = 'diagonal';
    const CROSS = 'cross';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'grid', 'diagonal', 'cross'];
    }
}

final class ImagesPdfMode
{
    const PERIMAGE = 'perImage';
    const COMBINED = 'combined';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['perImage', 'combined'];
    }
}

final class ImagesPictureFileType
{
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';
    const AVIF = 'avif';
    const SVG = 'svg';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'jpeg', 'webp', 'avif', 'svg'];
    }
}

final class ImagesPosition
{
    const CENTRE = 'centre';
    const TOP = 'top';
    const BOTTOM = 'bottom';
    const LEFT = 'left';
    const RIGHT = 'right';
    const TOP_LEFT = 'top-left';
    const TOP_RIGHT = 'top-right';
    const BOTTOM_LEFT = 'bottom-left';
    const BOTTOM_RIGHT = 'bottom-right';
    const ENTROPY = 'entropy';
    const ATTENTION = 'attention';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['centre', 'top', 'bottom', 'left', 'right', 'top-left', 'top-right', 'bottom-left', 'bottom-right', 'entropy', 'attention'];
    }
}

final class ImagesPosterTilesFit
{
    const COVER = 'cover';
    const STRETCH = 'stretch';
    const CONTAIN = 'contain';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['cover', 'stretch', 'contain'];
    }
}

final class ImagesPreset
{
    const A0 = 'a0';
    const A1 = 'a1';
    const A2 = 'a2';
    const A3 = 'a3';
    const A4 = 'a4';
    const A5 = 'a5';
    const A6 = 'a6';
    const A7 = 'a7';
    const B4 = 'b4';
    const B5 = 'b5';
    const LETTER = 'letter';
    const LEGAL = 'legal';
    const TABLOID = 'tabloid';
    const PHOTO_10X15 = 'photo-10x15';
    const PHOTO_13X18 = 'photo-13x18';
    const PHOTO_4X6 = 'photo-4x6';
    const PHOTO_5X7 = 'photo-5x7';
    const PHOTO_8X10 = 'photo-8x10';
    const PASSPORT = 'passport';
    const ID_CARD = 'id-card';
    const BUSINESS_CARD = 'business-card';
    const POSTCARD = 'postcard';
    const SQUARE_10 = 'square-10';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a0', 'a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'b4', 'b5', 'letter', 'legal', 'tabloid', 'photo-10x15', 'photo-13x18', 'photo-4x6', 'photo-5x7', 'photo-8x10', 'passport', 'id-card', 'business-card', 'postcard', 'square-10'];
    }
}

final class ImagesProfilePictureShape
{
    const CIRCLE = 'circle';
    const ROUNDED = 'rounded';
    const SQUIRCLE = 'squircle';
    const SQUARE = 'square';
    const HEXAGON = 'hexagon';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['circle', 'rounded', 'squircle', 'square', 'hexagon'];
    }
}

final class ImagesQrStyledFileType
{
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';
    const SVG = 'svg';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'jpeg', 'webp', 'svg'];
    }
}

final class ImagesQrStyledFrame
{
    const NONE = 'none';
    const BOX = 'box';
    const BANNER = 'banner';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'box', 'banner'];
    }
}

final class ImagesQrStyledGradient
{
    const NONE = 'none';
    const LINEAR = 'linear';
    const RADIAL = 'radial';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'linear', 'radial'];
    }
}

final class ImagesRedactTextMode
{
    const BOX = 'box';
    const BLUR = 'blur';
    const PIXELATE = 'pixelate';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['box', 'blur', 'pixelate'];
    }
}

final class ImagesRemoveBackgroundMode
{
    const EDGES = 'edges';
    const ALL = 'all';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['edges', 'all'];
    }
}

final class ImagesResample
{
    const LANCZOS3 = 'lanczos3';
    const LANCZOS2 = 'lanczos2';
    const CUBIC = 'cubic';
    const MITCHELL = 'mitchell';
    const NEAREST = 'nearest';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['lanczos3', 'lanczos2', 'cubic', 'mitchell', 'nearest'];
    }
}

final class ImagesResizeKernel
{
    const NEAREST = 'nearest';
    const LINEAR = 'linear';
    const CUBIC = 'cubic';
    const MITCHELL = 'mitchell';
    const LANCZOS2 = 'lanczos2';
    const LANCZOS3 = 'lanczos3';
    const MKS2013 = 'mks2013';
    const MKS2021 = 'mks2021';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['nearest', 'linear', 'cubic', 'mitchell', 'lanczos2', 'lanczos3', 'mks2013', 'mks2021'];
    }
}

final class ImagesResizePhysicalFit
{
    const COVER = 'cover';
    const CONTAIN = 'contain';
    const FILL = 'fill';
    const INSIDE = 'inside';
    const OUTSIDE = 'outside';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['cover', 'contain', 'fill', 'inside', 'outside'];
    }
}

final class ImagesResizePhysicalUnit
{
    const MM = 'mm';
    const CM = 'cm';
    const IN = 'in';
    const PT = 'pt';
    const PX = 'px';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['mm', 'cm', 'in', 'pt', 'px'];
    }
}

final class ImagesResizeTo
{
    const A = 'a';
    const B = 'b';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a', 'b', 'none'];
    }
}

final class ImagesRotate
{
    const N = 'N';
    const R = 'R';
    const L = 'L';
    const I = 'I';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['N', 'R', 'L', 'I'];
    }
}

final class ImagesScanCleanupMode
{
    const COLOR = 'color';
    const GRAY = 'gray';
    const BW = 'bw';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['color', 'gray', 'bw'];
    }
}

final class ImagesSheet
{
    const NONE = 'none';
    const V_4X6 = '4x6';
    const V_5X7 = '5x7';
    const A4 = 'a4';
    const LETTER = 'letter';
    const A6 = 'a6';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', '4x6', '5x7', 'a4', 'letter', 'a6'];
    }
}

final class ImagesSignatureMode
{
    const SOFT = 'soft';
    const HARD = 'hard';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['soft', 'hard'];
    }
}

final class ImagesSimilarityMode
{
    const PAIRS = 'pairs';
    const TOFIRST = 'tofirst';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['pairs', 'tofirst'];
    }
}

final class ImagesSocialPackFit
{
    const COVER = 'cover';
    const CONTAIN = 'contain';
    const FILL = 'fill';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['cover', 'contain', 'fill'];
    }
}

final class ImagesStampShape
{
    const ROUND = 'round';
    const OVAL = 'oval';
    const RECTANGLE = 'rectangle';
    const ROUNDED_RECTANGLE = 'rounded-rectangle';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['round', 'oval', 'rectangle', 'rounded-rectangle'];
    }
}

final class ImagesSvgEditOutput
{
    const SVG = 'svg';
    const PNG = 'png';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['svg', 'png'];
    }
}

final class ImagesSymbology
{
    const CODE128 = 'code128';
    const CODE39 = 'code39';
    const EAN13 = 'ean13';
    const EAN8 = 'ean8';
    const UPCA = 'upca';
    const ITF = 'itf';
    const CODABAR = 'codabar';
    const DATAMATRIX = 'datamatrix';
    const PDF417 = 'pdf417';
    const AZTEC = 'aztec';
    const QRCODE = 'qrcode';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['code128', 'code39', 'ean13', 'ean8', 'upca', 'itf', 'codabar', 'datamatrix', 'pdf417', 'aztec', 'qrcode'];
    }
}

final class ImagesTransformBlendMode
{
    const OVER = 'over';
    const MULTIPLY = 'multiply';
    const SCREEN = 'screen';
    const OVERLAY = 'overlay';
    const DARKEN = 'darken';
    const LIGHTEN = 'lighten';
    const COLOR_DODGE = 'color-dodge';
    const COLOR_BURN = 'color-burn';
    const HARD_LIGHT = 'hard-light';
    const SOFT_LIGHT = 'soft-light';
    const DIFFERENCE = 'difference';
    const EXCLUSION = 'exclusion';
    const ADD = 'add';
    const SATURATE = 'saturate';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['over', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'color-dodge', 'color-burn', 'hard-light', 'soft-light', 'difference', 'exclusion', 'add', 'saturate'];
    }
}

final class ImagesVectorizeFileType
{
    const SVG = 'svg';
    const PDF = 'pdf';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['svg', 'pdf'];
    }
}

final class MetaDirection
{
    const INPUT = 'input';
    const OUTPUT = 'output';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['input', 'output'];
    }
}

final class MetaFamily
{
    const IMAGE = 'image';
    const DOCUMENT = 'document';
    const DATA = 'data';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['image', 'document', 'data'];
    }
}

final class MetaStatus
{
    const SUPPORTED = 'supported';
    const PLANNED = 'planned';
    const ALL = 'all';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['supported', 'planned', 'all'];
    }
}

final class Mode
{
    const READ = 'read';
    const MERGE = 'merge';
    const REPLACE = 'replace';
    const STRIP = 'strip';
    const KEEP = 'keep';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['read', 'merge', 'replace', 'strip', 'keep'];
    }
}

final class Orientation
{
    const AUTO = 'auto';
    const PORTRAIT = 'portrait';
    const LANDSCAPE = 'landscape';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'portrait', 'landscape'];
    }
}

final class Orientation2
{
    const PORTRAIT = 'portrait';
    const LANDSCAPE = 'landscape';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['portrait', 'landscape'];
    }
}

final class Output
{
    const PDF = 'pdf';
    const ZIP = 'zip';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['pdf', 'zip'];
    }
}

final class OutputBundle
{
    const ZIP = 'zip';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['zip'];
    }
}

final class Paper
{
    const A4 = 'a4';
    const LETTER = 'letter';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a4', 'letter'];
    }
}

final class PdfsAction
{
    const DELETE = 'delete';
    const KEEP = 'keep';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['delete', 'keep'];
    }
}

final class PdfsAlignment
{
    const LEFT = 'left';
    const CENTER = 'center';
    const RIGHT = 'right';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['left', 'center', 'right'];
    }
}

final class PdfsAnchorOccurrence
{
    const FIRST = 'first';
    const LAST = 'last';
    const ALL = 'all';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['first', 'last', 'all'];
    }
}

final class PdfsAnchorPosition
{
    const RIGHT = 'right';
    const LEFT = 'left';
    const BELOW = 'below';
    const ABOVE = 'above';
    const OVER = 'over';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['right', 'left', 'below', 'above', 'over'];
    }
}

final class PdfsAnnotationsOperation
{
    const LIST = 'list';
    const REMOVE = 'remove';
    const FLATTEN = 'flatten';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['list', 'remove', 'flatten'];
    }
}

final class PdfsAttachmentsOperation
{
    const LIST = 'list';
    const ADD = 'add';
    const EXTRACT = 'extract';
    const REMOVE = 'remove';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['list', 'add', 'extract', 'remove'];
    }
}

final class PdfsAutoRotateMode
{
    const OSD = 'osd';
    const PORTRAIT = 'portrait';
    const LANDSCAPE = 'landscape';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['osd', 'portrait', 'landscape'];
    }
}

final class PdfsBatesPosition
{
    const BOTTOM_RIGHT = 'bottom-right';
    const BOTTOM_LEFT = 'bottom-left';
    const BOTTOM_CENTER = 'bottom-center';
    const TOP_RIGHT = 'top-right';
    const TOP_LEFT = 'top-left';
    const TOP_CENTER = 'top-center';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['bottom-right', 'bottom-left', 'bottom-center', 'top-right', 'top-left', 'top-center'];
    }
}

final class PdfsBinding
{
    const LEFT = 'left';
    const RIGHT = 'right';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['left', 'right'];
    }
}

final class PdfsBookmarksOperation
{
    const LIST = 'list';
    const SET = 'set';
    const CLEAR = 'clear';
    const TOC = 'toc';
    const LABELS = 'labels';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['list', 'set', 'clear', 'toc', 'labels'];
    }
}

final class PdfsChecksItem
{
    const STRUCTURE = 'structure';
    const FONTS = 'fonts';
    const SIGNATURES = 'signatures';
    const SECURITY = 'security';
    const PDFA = 'pdfa';
    const PDFUA = 'pdfua';
    const ACCESSIBILITY = 'accessibility';
    const PROPERTIES = 'properties';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['structure', 'fonts', 'signatures', 'security', 'pdfa', 'pdfua', 'accessibility', 'properties'];
    }
}

final class PdfsColor
{
    const REGISTRATION = 'registration';
    const BLACK = 'black';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['registration', 'black'];
    }
}

final class PdfsCompareMode
{
    const TEXT = 'text';
    const VISUAL = 'visual';
    const PAGES = 'pages';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'visual', 'pages'];
    }
}

final class PdfsCompatibility
{
    const V_1_4 = '1.4';
    const V_1_5 = '1.5';
    const V_1_6 = '1.6';
    const V_1_7 = '1.7';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['1.4', '1.5', '1.6', '1.7'];
    }
}

final class PdfsDarkModeMode
{
    const INVERT = 'invert';
    const NIGHT = 'night';
    const SEPIA = 'sepia';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['invert', 'night', 'sepia'];
    }
}

final class PdfsDirection
{
    const CLOCKWISE = 'clockwise';
    const COUNTERCLOCKWISE = 'counterclockwise';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['clockwise', 'counterclockwise'];
    }
}

final class PdfsEngine
{
    const SHARP = 'sharp';
    const QPDF = 'qpdf';
    const GS = 'gs';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sharp', 'qpdf', 'gs'];
    }
}

final class PdfsExtractOutput
{
    const SINGLE = 'single';
    const PERPAGE = 'perPage';
    const PERRANGE = 'perRange';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['single', 'perPage', 'perRange'];
    }
}

final class PdfsFit
{
    const CONTAIN = 'contain';
    const COVER = 'cover';
    const STRETCH = 'stretch';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['contain', 'cover', 'stretch', 'none'];
    }
}

final class PdfsFlattenAnnotations
{
    const ALL = 'all';
    const PRINT = 'print';
    const SCREEN = 'screen';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'print', 'screen'];
    }
}

final class PdfsFont
{
    const HELVETICA = 'helvetica';
    const HELVETICA_BOLD = 'helvetica-bold';
    const TIMES = 'times';
    const COURIER = 'courier';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['helvetica', 'helvetica-bold', 'times', 'courier'];
    }
}

final class PdfsFormsBulkOutput
{
    const ZIP = 'zip';
    const MERGED = 'merged';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['zip', 'merged'];
    }
}

final class PdfsFormsFormat
{
    const JSON = 'json';
    const FDF = 'fdf';
    const XFDF = 'xfdf';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['json', 'fdf', 'xfdf'];
    }
}

final class PdfsFormsOperation
{
    const FLATTEN = 'flatten';
    const FILL = 'fill';
    const FILLANDFLATTEN = 'fillAndFlatten';
    const LISTFIELDS = 'listFields';
    const CREATEFIELD = 'createField';
    const EDITFIELD = 'editField';
    const EXPORTDATA = 'exportData';
    const IMPORTDATA = 'importData';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['flatten', 'fill', 'fillAndFlatten', 'listFields', 'createField', 'editField', 'exportData', 'importData'];
    }
}

final class PdfsImageColorSpace
{
    const SRGB = 'srgb';
    const GRAYSCALE = 'grayscale';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['srgb', 'grayscale'];
    }
}

final class PdfsInspectPdfaFlavour
{
    const AUTO = 'auto';
    const V_1A = '1a';
    const V_1B = '1b';
    const V_2A = '2a';
    const V_2B = '2b';
    const V_2U = '2u';
    const V_3A = '3a';
    const V_3B = '3b';
    const V_3U = '3u';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', '1a', '1b', '2a', '2b', '2u', '3a', '3b', '3u'];
    }
}

final class PdfsKeep
{
    const FIRST = 'first';
    const LAST = 'last';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['first', 'last'];
    }
}

final class PdfsKeyLength
{
    const V_40 = 40;
    const V_128 = 128;
    const V_256 = 256;

    /** @return array<int,string|int> */
    public static function values()
    {
        return [40, 128, 256];
    }
}

final class PdfsKind
{
    const ALL = 'all';
    const EXTERNAL = 'external';
    const INTERNAL = 'internal';
    const EMAIL = 'email';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'external', 'internal', 'email'];
    }
}

final class PdfsLayersOperation
{
    const LIST = 'list';
    const SET = 'set';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['list', 'set'];
    }
}

final class PdfsLayoutOperation
{
    const CROP = 'crop';
    const RESIZE = 'resize';
    const BOOKLET = 'booklet';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['crop', 'resize', 'booklet'];
    }
}

final class PdfsLeftover
{
    const KEEP = 'keep';
    const DROP = 'drop';
    const ERROR = 'error';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'drop', 'error'];
    }
}

final class PdfsLevel
{
    const ALL = 'all';
    const PRINT = 'print';
    const SCREEN = 'screen';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'print', 'screen'];
    }
}

final class PdfsLinksOperation
{
    const LIST = 'list';
    const CHECK = 'check';
    const REMOVE = 'remove';
    const AUTO_LINK = 'auto-link';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['list', 'check', 'remove', 'auto-link'];
    }
}

final class PdfsMatch
{
    const ANY = 'any';
    const ALL = 'all';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['any', 'all'];
    }
}

final class PdfsMergeMode
{
    const CONCATENATE = 'concatenate';
    const COLLATE = 'collate';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['concatenate', 'collate'];
    }
}

final class PdfsModify
{
    const ALL = 'all';
    const ANNOTATE = 'annotate';
    const FORM = 'form';
    const ASSEMBLY = 'assembly';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['all', 'annotate', 'form', 'assembly', 'none'];
    }
}

final class PdfsNumbering
{
    const ARABIC = 'arabic';
    const ROMAN = 'roman';
    const ROMAN_2 = 'ROMAN';
    const ALPHA = 'alpha';
    const ALPHA_2 = 'ALPHA';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['arabic', 'roman', 'ROMAN', 'alpha', 'ALPHA'];
    }
}

final class PdfsOcrMode
{
    const AUTO = 'auto';
    const TABLE = 'table';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'table'];
    }
}

final class PdfsOcrOutput
{
    const TEXT = 'text';
    const PDF = 'pdf';
    const PDFA = 'pdfa';
    const DOCX = 'docx';
    const JSON = 'json';
    const TSV = 'tsv';
    const HOCR = 'hocr';
    const ALTO = 'alto';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'pdf', 'pdfa', 'docx', 'json', 'tsv', 'hocr', 'alto'];
    }
}

final class PdfsOp
{
    const ROTATE = 'rotate';
    const DELETEPAGES = 'deletePages';
    const REORDER = 'reorder';
    const SETPAGESIZE = 'setPageSize';
    const SETCROPBOX = 'setCropBox';
    const INSERTBLANKPAGE = 'insertBlankPage';
    const INSERTIMAGE = 'insertImage';
    const DRAWSHAPE = 'drawShape';
    const ADDLINK = 'addLink';
    const ADDBOOKMARK = 'addBookmark';
    const ANNOTATE = 'annotate';
    const SETVIEWERPREFERENCES = 'setViewerPreferences';
    const NUP = 'nUp';
    const SPLITPAGE = 'splitPage';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['rotate', 'deletePages', 'reorder', 'setPageSize', 'setCropBox', 'insertBlankPage', 'insertImage', 'drawShape', 'addLink', 'addBookmark', 'annotate', 'setViewerPreferences', 'nUp', 'splitPage'];
    }
}

final class PdfsOptimizeProfile
{
    const SCREEN = 'screen';
    const EBOOK = 'ebook';
    const PRINTER = 'printer';
    const PREPRESS = 'prepress';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['screen', 'ebook', 'printer', 'prepress'];
    }
}

final class PdfsOrientation
{
    const AUTO = 'auto';
    const PORTRAIT = 'portrait';
    const LANDSCAPE = 'landscape';
    const KEEP = 'keep';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'portrait', 'landscape', 'keep'];
    }
}

final class PdfsPatternsItem
{
    const EMAIL = 'email';
    const SSN = 'ssn';
    const CREDITCARD = 'creditCard';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['email', 'ssn', 'creditCard'];
    }
}

final class PdfsPlaceSignaturePosition
{
    const BOTTOM_RIGHT = 'bottom-right';
    const BOTTOM_LEFT = 'bottom-left';
    const BOTTOM_CENTER = 'bottom-center';
    const TOP_RIGHT = 'top-right';
    const TOP_LEFT = 'top-left';
    const TOP_CENTER = 'top-center';
    const CENTER = 'center';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['bottom-right', 'bottom-left', 'bottom-center', 'top-right', 'top-left', 'top-center', 'center'];
    }
}

final class PdfsPreflightProfile
{
    const WEB = 'web';
    const PRINT = 'print';
    const PREPRESS = 'prepress';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['web', 'print', 'prepress'];
    }
}

final class PdfsPrint
{
    const FULL = 'full';
    const LOW = 'low';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['full', 'low', 'none'];
    }
}

final class PdfsQuality
{
    const KEEP = 'keep';
    const SCREEN = 'screen';
    const EBOOK = 'ebook';
    const PRINTER = 'printer';
    const PREPRESS = 'prepress';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['keep', 'screen', 'ebook', 'printer', 'prepress'];
    }
}

final class PdfsRemoveItem
{
    const JAVASCRIPT = 'javascript';
    const ACTIONS = 'actions';
    const ATTACHMENTS = 'attachments';
    const EMBEDDED_MEDIA = 'embedded_media';
    const LINKS = 'links';
    const METADATA = 'metadata';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['javascript', 'actions', 'attachments', 'embedded_media', 'links', 'metadata'];
    }
}

final class PdfsSecurityOperation
{
    const ENCRYPT = 'encrypt';
    const DECRYPT = 'decrypt';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['encrypt', 'decrypt'];
    }
}

final class PdfsSplitByCodeMode
{
    const SEPARATOR = 'separator';
    const VALUE = 'value';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['separator', 'value'];
    }
}

final class PdfsSplitMode
{
    const EVERY = 'every';
    const BOOKMARKS = 'bookmarks';
    const BLANK = 'blank';
    const SIZE = 'size';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['every', 'bookmarks', 'blank', 'size'];
    }
}

final class PdfsStandardsItem
{
    const PDFA = 'pdfa';
    const PDFUA = 'pdfua';
    const ACCESSIBILITY = 'accessibility';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['pdfa', 'pdfua', 'accessibility'];
    }
}

final class PdfsStartWith
{
    const FIRST = 'first';
    const SECOND = 'second';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['first', 'second'];
    }
}

final class PdfsTablesFormat
{
    const JSON = 'json';
    const CSV = 'csv';
    const XLSX = 'xlsx';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['json', 'csv', 'xlsx'];
    }
}

final class PdfsTextFormat
{
    const TEXT = 'text';
    const MARKDOWN = 'markdown';
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'markdown', 'html'];
    }
}

final class PdfsToImagesFormat
{
    const JPEG = 'jpeg';
    const JPG = 'jpg';
    const PNG = 'png';
    const WEBP = 'webp';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['jpeg', 'jpg', 'png', 'webp'];
    }
}

final class PdfsType
{
    const TEXT = 'text';
    const CHECKBOX = 'checkbox';
    const RADIO = 'radio';
    const DROPDOWN = 'dropdown';
    const OPTIONLIST = 'optionList';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['text', 'checkbox', 'radio', 'dropdown', 'optionList'];
    }
}

final class PdfsUnit
{
    const PT = 'pt';
    const PERCENT = 'percent';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['pt', 'percent'];
    }
}

final class PdfsUnmatched
{
    const PREVIOUS = 'previous';
    const OWN = 'own';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['previous', 'own'];
    }
}

final class PdfsValidatePdfaFlavour
{
    const AUTO = 'auto';
    const V_1A = '1a';
    const V_1B = '1b';
    const V_2A = '2a';
    const V_2B = '2b';
    const V_2U = '2u';
    const V_3A = '3a';
    const V_3B = '3b';
    const V_3U = '3u';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', '1a', '1b', '2a', '2b', '2u', '3a', '3b', '3u'];
    }
}

final class PdfsWatermarkMode
{
    const STAMP = 'stamp';
    const OVERLAY = 'overlay';
    const UNDERLAY = 'underlay';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['stamp', 'overlay', 'underlay'];
    }
}

final class PictureOutput
{
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';
    const AVIF = 'avif';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'jpeg', 'webp', 'avif'];
    }
}

final class RasterFormat
{
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'jpeg', 'webp'];
    }
}

final class RenderAxis
{
    const AUTO = 'auto';
    const DAY = 'day';
    const WEEK = 'week';
    const MONTH = 'month';
    const QUARTER = 'quarter';
    const YEAR = 'year';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'day', 'week', 'month', 'quarter', 'year'];
    }
}

final class RenderBarcodeType
{
    const CODE128 = 'code128';
    const CODE39 = 'code39';
    const EAN13 = 'ean13';
    const EAN8 = 'ean8';
    const UPCA = 'upca';
    const ITF14 = 'itf14';
    const DATAMATRIX = 'datamatrix';
    const PDF417 = 'pdf417';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['code128', 'code39', 'ean13', 'ean8', 'upca', 'itf14', 'datamatrix', 'pdf417'];
    }
}

final class RenderBorders
{
    const ROWS = 'rows';
    const ALL = 'all';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['rows', 'all', 'none'];
    }
}

final class RenderBulletStyle
{
    const DISC = 'disc';
    const DASH = 'dash';
    const ARROW = 'arrow';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['disc', 'dash', 'arrow', 'none'];
    }
}

final class RenderBundle
{
    const NONE = 'none';
    const ZIP = 'zip';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'zip'];
    }
}

final class RenderCalendarOrientation
{
    const LANDSCAPE = 'landscape';
    const PORTRAIT = 'portrait';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['landscape', 'portrait'];
    }
}

final class RenderCalendarView
{
    const MONTH = 'month';
    const YEAR = 'year';
    const WEEK = 'week';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['month', 'year', 'week'];
    }
}

final class RenderCase
{
    const LOWER = 'lower';
    const KEEP = 'keep';
    const TITLE = 'title';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['lower', 'keep', 'title'];
    }
}

final class RenderCodePosition
{
    const RIGHT = 'right';
    const LEFT = 'left';
    const BOTTOM = 'bottom';
    const TOP = 'top';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['right', 'left', 'bottom', 'top'];
    }
}

final class RenderCodeTheme
{
    const GITHUB_DARK = 'github-dark';
    const GITHUB = 'github';
    const ONE_DARK = 'one-dark';
    const ONE_LIGHT = 'one-light';
    const MONOKAI = 'monokai';
    const NORD = 'nord';
    const DRACULA = 'dracula';
    const NIGHT_OWL = 'night-owl';
    const TOKYO_NIGHT = 'tokyo-night';
    const SOLARIZED_DARK = 'solarized-dark';
    const SOLARIZED_LIGHT = 'solarized-light';
    const VS_DARK = 'vs-dark';
    const VS = 'vs';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['github-dark', 'github', 'one-dark', 'one-light', 'monokai', 'nord', 'dracula', 'night-owl', 'tokyo-night', 'solarized-dark', 'solarized-light', 'vs-dark', 'vs'];
    }
}

final class RenderColorBy
{
    const SINGLE = 'single';
    const GROUP = 'group';
    const VALUE = 'value';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['single', 'group', 'value'];
    }
}

final class RenderColorScheme
{
    const LIGHT = 'light';
    const DARK = 'dark';
    const NO_PREFERENCE = 'no-preference';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['light', 'dark', 'no-preference'];
    }
}

final class RenderDateFormat
{
    const SHORT = 'short';
    const LONG = 'long';
    const YEAR = 'year';
    const NUMERIC = 'numeric';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['short', 'long', 'year', 'numeric'];
    }
}

final class RenderDesign
{
    const CERTIFICATE = 'certificate';
    const BUSINESS_CARD = 'business-card';
    const FLYER = 'flyer';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['certificate', 'business-card', 'flyer'];
    }
}

final class RenderDesignsOrientation
{
    const AUTO = 'auto';
    const LANDSCAPE = 'landscape';
    const PORTRAIT = 'portrait';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'landscape', 'portrait'];
    }
}

final class RenderDesignsTemplate
{
    const CLASSIC = 'classic';
    const MODERN = 'modern';
    const BOLD = 'bold';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['classic', 'modern', 'bold'];
    }
}

final class RenderDevice
{
    const IPHONE_SE = 'iphone-se';
    const IPHONE_14 = 'iphone-14';
    const IPHONE_14_PRO_MAX = 'iphone-14-pro-max';
    const PIXEL_7 = 'pixel-7';
    const GALAXY_S20 = 'galaxy-s20';
    const IPAD = 'ipad';
    const IPAD_PRO = 'ipad-pro';
    const ANDROID_TABLET = 'android-tablet';
    const LAPTOP = 'laptop';
    const DESKTOP = 'desktop';
    const DESKTOP_4K = 'desktop-4k';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['iphone-se', 'iphone-14', 'iphone-14-pro-max', 'pixel-7', 'galaxy-s20', 'ipad', 'ipad-pro', 'android-tablet', 'laptop', 'desktop', 'desktop-4k'];
    }
}

final class RenderDiagramTheme
{
    const DEFAULT = 'default';
    const NEUTRAL = 'neutral';
    const DARK = 'dark';
    const FOREST = 'forest';
    const BASE = 'base';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['default', 'neutral', 'dark', 'forest', 'base'];
    }
}

final class RenderDisplay
{
    const BLOCK = 'block';
    const INLINE = 'inline';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['block', 'inline'];
    }
}

final class RenderEngine
{
    const DOT = 'dot';
    const NEATO = 'neato';
    const FDP = 'fdp';
    const CIRCO = 'circo';
    const TWOPI = 'twopi';
    const OSAGE = 'osage';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['dot', 'neato', 'fdp', 'circo', 'twopi', 'osage'];
    }
}

final class RenderFit
{
    const STRICT = 'strict';
    const COVER = 'cover';
    const CONTAIN = 'contain';
    const STRETCH = 'stretch';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['strict', 'cover', 'contain', 'stretch'];
    }
}

final class RenderFont
{
    const SANS = 'sans';
    const SERIF = 'serif';
    const MONO = 'mono';
    const ROUNDED = 'rounded';
    const HAND = 'hand';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['sans', 'serif', 'mono', 'rounded', 'hand'];
    }
}

final class RenderHandwritingPaper
{
    const LINED = 'lined';
    const SQUARED = 'squared';
    const DOTTED = 'dotted';
    const BLANK = 'blank';
    const LEGAL = 'legal';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['lined', 'squared', 'dotted', 'blank', 'legal'];
    }
}

final class RenderHtmlToImageFormat
{
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';
    const AVIF = 'avif';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'jpeg', 'webp', 'avif'];
    }
}

final class RenderHtmlToPdfFormat
{
    const A0 = 'A0';
    const A1 = 'A1';
    const A2 = 'A2';
    const A3 = 'A3';
    const A4 = 'A4';
    const A5 = 'A5';
    const A6 = 'A6';
    const LETTER = 'Letter';
    const LEGAL = 'Legal';
    const TABLOID = 'Tabloid';
    const LEDGER = 'Ledger';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['A0', 'A1', 'A2', 'A3', 'A4', 'A5', 'A6', 'Letter', 'Legal', 'Tabloid', 'Ledger'];
    }
}

final class RenderImagePosition
{
    const TOP = 'top';
    const LEFT = 'left';
    const RIGHT = 'right';
    const BACKGROUND = 'background';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['top', 'left', 'right', 'background'];
    }
}

final class RenderLabelsPaper
{
    const A4 = 'a4';
    const LETTER = 'letter';
    const LEGAL = 'legal';
    const A5 = 'a5';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a4', 'letter', 'legal', 'a5'];
    }
}

final class RenderLanguage
{
    const EN = 'en';
    const DE = 'de';
    const ES = 'es';
    const FR = 'fr';
    const PT = 'pt';
    const IT = 'it';
    const NONE = 'none';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['en', 'de', 'es', 'fr', 'pt', 'it', 'none'];
    }
}

final class RenderLayout
{
    const AVERY_5160 = 'avery-5160';
    const AVERY_5161 = 'avery-5161';
    const AVERY_5163 = 'avery-5163';
    const AVERY_5167 = 'avery-5167';
    const AVERY_5262 = 'avery-5262';
    const AVERY_5160_NAME = 'avery-5160-name';
    const AVERY_L7160 = 'avery-l7160';
    const AVERY_L7161 = 'avery-l7161';
    const AVERY_L7163 = 'avery-l7163';
    const AVERY_L7651 = 'avery-l7651';
    const AVERY_L7165 = 'avery-l7165';
    const A4_2X7 = 'a4-2x7';
    const A4_3X8 = 'a4-3x8';
    const A4_4X10 = 'a4-4x10';
    const CUSTOM = 'custom';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['avery-5160', 'avery-5161', 'avery-5163', 'avery-5167', 'avery-5262', 'avery-5160-name', 'avery-l7160', 'avery-l7161', 'avery-l7163', 'avery-l7651', 'avery-l7165', 'a4-2x7', 'a4-3x8', 'a4-4x10', 'custom'];
    }
}

final class RenderMapProjection
{
    const EQUIRECTANGULAR = 'equirectangular';
    const MERCATOR = 'mercator';
    const EQUAL_EARTH = 'equal-earth';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['equirectangular', 'mercator', 'equal-earth'];
    }
}

final class RenderMapView
{
    const WORLD = 'world';
    const FIT = 'fit';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['world', 'fit'];
    }
}

final class RenderMediaType
{
    const SCREEN = 'screen';
    const PRINT = 'print';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['screen', 'print'];
    }
}

final class RenderMode
{
    const OVERLAY = 'overlay';
    const SIDE_BY_SIDE = 'side-by-side';
    const MASK = 'mask';
    const BLEND = 'blend';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['overlay', 'side-by-side', 'mask', 'blend'];
    }
}

final class RenderModel3dProjection
{
    const ORTHOGRAPHIC = 'orthographic';
    const PERSPECTIVE = 'perspective';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['orthographic', 'perspective'];
    }
}

final class RenderModel3dView
{
    const ISOMETRIC = 'isometric';
    const FRONT = 'front';
    const BACK = 'back';
    const LEFT = 'left';
    const RIGHT = 'right';
    const TOP = 'top';
    const BOTTOM = 'bottom';
    const PERSPECTIVE = 'perspective';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['isometric', 'front', 'back', 'left', 'right', 'top', 'bottom', 'perspective'];
    }
}

final class RenderOutput
{
    const SVG = 'svg';
    const PNG = 'png';
    const JPEG = 'jpeg';
    const WEBP = 'webp';
    const AVIF = 'avif';
    const PDF = 'pdf';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['svg', 'png', 'jpeg', 'webp', 'avif', 'pdf'];
    }
}

final class RenderOutput2
{
    const PDF = 'pdf';
    const PNG = 'png';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['pdf', 'png'];
    }
}

final class RenderOutput3
{
    const PNG = 'png';
    const PDF = 'pdf';
    const SVG = 'svg';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'pdf', 'svg'];
    }
}

final class RenderOutput4
{
    const PNG = 'png';
    const PDF = 'pdf';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['png', 'pdf'];
    }
}

final class RenderPalette
{
    const DEFAULT = 'default';
    const PASTEL = 'pastel';
    const VIVID = 'vivid';
    const MONO = 'mono';
    const OCEAN = 'ocean';
    const SUNSET = 'sunset';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['default', 'pastel', 'vivid', 'mono', 'ocean', 'sunset'];
    }
}

final class RenderPaper
{
    const A4 = 'a4';
    const LETTER = 'letter';
    const A3 = 'a3';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['a4', 'letter', 'a3'];
    }
}

final class RenderPdfa
{
    const V_1B = '1b';
    const V_2B = '2b';
    const V_3B = '3b';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['1b', '2b', '3b'];
    }
}

final class RenderPen
{
    const FINE = 'fine';
    const MEDIUM = 'medium';
    const THICK = 'thick';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['fine', 'medium', 'thick'];
    }
}

final class RenderPhotoShape
{
    const CIRCLE = 'circle';
    const ROUNDED = 'rounded';
    const SQUARE = 'square';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['circle', 'rounded', 'square'];
    }
}

final class RenderResumeTemplate
{
    const CLASSIC = 'classic';
    const MODERN = 'modern';
    const MINIMAL = 'minimal';
    const SIDEBAR = 'sidebar';
    const COMPACT = 'compact';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['classic', 'modern', 'minimal', 'sidebar', 'compact'];
    }
}

final class RenderRotation
{
    const NONE = 'none';
    const QUARTER = 'quarter';
    const MIXED = 'mixed';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['none', 'quarter', 'mixed'];
    }
}

final class RenderSameSite
{
    const STRICT = 'Strict';
    const LAX = 'Lax';
    const NONE = 'None';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['Strict', 'Lax', 'None'];
    }
}

final class RenderScope
{
    const HOST = 'host';
    const DOMAIN = 'domain';
    const PATH = 'path';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['host', 'domain', 'path'];
    }
}

final class RenderShape
{
    const RECTANGLE = 'rectangle';
    const ELLIPSE = 'ellipse';
    const HEART = 'heart';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['rectangle', 'ellipse', 'heart'];
    }
}

final class RenderSide
{
    const FRONT = 'front';
    const BACK = 'back';
    const BOTH = 'both';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['front', 'back', 'both'];
    }
}

final class RenderSiteCaptureColorScheme
{
    const LIGHT = 'light';
    const DARK = 'dark';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['light', 'dark'];
    }
}

final class RenderSiteCaptureWaitUntil
{
    const LOAD = 'load';
    const DOMCONTENTLOADED = 'domcontentloaded';
    const NETWORKIDLE0 = 'networkidle0';
    const NETWORKIDLE2 = 'networkidle2';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['load', 'domcontentloaded', 'networkidle0', 'networkidle2'];
    }
}

final class RenderSizeBy
{
    const FIXED = 'fixed';
    const VALUE = 'value';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['fixed', 'value'];
    }
}

final class RenderSort
{
    const INPUT = 'input';
    const START = 'start';
    const END = 'end';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['input', 'start', 'end'];
    }
}

final class RenderStyle
{
    const NORMAL = 'normal';
    const ITALIC = 'italic';
    const OBLIQUE = 'oblique';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['normal', 'italic', 'oblique'];
    }
}

final class RenderSyntax
{
    const AUTO = 'auto';
    const MERMAID = 'mermaid';
    const DOT = 'dot';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['auto', 'mermaid', 'dot'];
    }
}

final class RenderTableTheme
{
    const LIGHT = 'light';
    const DARK = 'dark';
    const BLUE = 'blue';
    const GREEN = 'green';
    const MINIMAL = 'minimal';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['light', 'dark', 'blue', 'green', 'minimal'];
    }
}

final class RenderTheme
{
    const LIGHT = 'light';
    const DARK = 'dark';
    const WARM = 'warm';
    const MONO = 'mono';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['light', 'dark', 'warm', 'mono'];
    }
}

final class RenderTimelineStyle
{
    const GANTT = 'gantt';
    const TIMELINE = 'timeline';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['gantt', 'timeline'];
    }
}

final class RenderType
{
    const IMAGE = 'image';
    const STYLESHEET = 'stylesheet';
    const SCRIPT = 'script';
    const FONT = 'font';
    const MEDIA = 'media';
    const XHR = 'xhr';
    const FETCH = 'fetch';
    const WEBSOCKET = 'websocket';
    const OTHER = 'other';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['image', 'stylesheet', 'script', 'font', 'media', 'xhr', 'fetch', 'websocket', 'other'];
    }
}

final class RenderUp
{
    const Z = 'z';
    const Y = 'y';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['z', 'y'];
    }
}

final class RenderValign
{
    const TOP = 'top';
    const MIDDLE = 'middle';
    const BOTTOM = 'bottom';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['top', 'middle', 'bottom'];
    }
}

final class RenderWaitUntil
{
    const LOAD = 'load';
    const DOMCONTENTLOADED = 'domcontentloaded';
    const NETWORKIDLE0 = 'networkidle0';
    const NETWORKIDLE2 = 'networkidle2';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['load', 'domcontentloaded', 'networkidle0', 'networkidle2'];
    }
}

final class RenderWeekStart
{
    const MONDAY = 'monday';
    const SUNDAY = 'sunday';
    const SATURDAY = 'saturday';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['monday', 'sunday', 'saturday'];
    }
}

final class RenderWeight
{
    const COUNT = 'count';
    const LOG = 'log';
    const RANK = 'rank';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['count', 'log', 'rank'];
    }
}

final class ResizeFit
{
    const FIT = 'fit';
    const COVER = 'cover';
    const PAD = 'pad';
    const FORCE = 'force';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['fit', 'cover', 'pad', 'force'];
    }
}

final class Response
{
    const URL = 'url';
    const BINARY = 'binary';
    const BASE64 = 'base64';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['url', 'binary', 'base64'];
    }
}

final class TemplatesKind
{
    const HTML = 'html';
    const DOCX = 'docx';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['html', 'docx'];
    }
}

final class TemplatesPostKind
{
    const HTML = 'html';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['html'];
    }
}

final class Theme
{
    const LIGHT = 'light';
    const DARK = 'dark';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['light', 'dark'];
    }
}

final class Type
{
    const BAR = 'bar';
    const LINE = 'line';
    const AREA = 'area';
    const SCATTER = 'scatter';
    const PIE = 'pie';
    const DONUT = 'donut';
    const STACKED_BAR = 'stacked-bar';
    const GROUPED_BAR = 'grouped-bar';
    const HISTOGRAM = 'histogram';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['bar', 'line', 'area', 'scatter', 'pie', 'donut', 'stacked-bar', 'grouped-bar', 'histogram'];
    }
}

final class UsageRange
{
    const PERIOD = 'period';
    const V_7D = '7d';
    const V_30D = '30d';
    const MONTH = 'month';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['period', '7d', '30d', 'month'];
    }
}

final class WatermarkPosition
{
    const CENTER = 'center';
    const TOP_LEFT = 'top-left';
    const TOP_RIGHT = 'top-right';
    const BOTTOM_LEFT = 'bottom-left';
    const BOTTOM_RIGHT = 'bottom-right';
    const TOP = 'top';
    const BOTTOM = 'bottom';
    const LEFT = 'left';
    const RIGHT = 'right';

    /** @return array<int,string|int> */
    public static function values()
    {
        return ['center', 'top-left', 'top-right', 'bottom-left', 'bottom-right', 'top', 'bottom', 'left', 'right'];
    }
}
