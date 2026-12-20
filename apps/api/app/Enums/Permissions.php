<?php

namespace App\Enums;

use App\Enums\Attributes\Abilities;
use App\Enums\Attributes\Description;
use App\Enums\Attributes\Group;
use App\Enums\Attributes\Module;
use App\Traits\Enum\Arrayable;
use App\Traits\Enum\PermissionAttributes;

/**
 * Permission catalog. Each permission is stored as "{caseValue}_{ability}".
 */
enum Permissions: string
{
    use Arrayable, PermissionAttributes;

    /*
    |--------------------------------------------------------------------------
    | CONTENT
    |--------------------------------------------------------------------------
    */
    #[Module('Articles')]
    #[Group('Content')]
    #[Description('Write and manage news articles. "Update Any" edits other people\'s stories; "Publish" makes them live.')]
    #[Abilities(['access', 'create', 'update', 'update_any', 'delete', 'publish', 'feature'])]
    case ARTICLE = 'article';

    #[Module('Categories')]
    #[Group('Content')]
    #[Description('Manage news categories and subcategories.')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case CATEGORY = 'category';

    #[Module('Tags')]
    #[Group('Content')]
    #[Description('Manage article tags.')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case TAG = 'tag';

    #[Module('Authors')]
    #[Group('Content')]
    #[Description('Manage author / reporter profiles shown on bylines.')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case AUTHOR = 'author';

    #[Module('Breaking News')]
    #[Group('Content')]
    #[Description('Manage the breaking news ticker.')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case BREAKING_NEWS = 'breaking_news';

    #[Module('AI Assistant')]
    #[Group('Content')]
    #[Description('Use AI suggestions in the article editor. "Draft" writes a full story from notes; "Manage" opens the AI Assistant settings (provider, API keys, limits).')]
    #[Abilities(['access', 'draft', 'manage'])]
    case AI_ASSISTANT = 'ai_assistant';

    /*
    |--------------------------------------------------------------------------
    | MEDIA
    |--------------------------------------------------------------------------
    */
    #[Module('Media Library')]
    #[Group('Media Library')]
    #[Description('Upload and manage images, videos and documents.')]
    #[Abilities(['access', 'upload', 'update', 'delete'])]
    case MEDIA = 'media';

    #[Module('Photo Galleries')]
    #[Group('Media Library')]
    #[Description('Manage photo gallery albums.')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case GALLERY_PHOTO = 'gallery_photo';

    #[Module('Video Galleries')]
    #[Group('Media Library')]
    #[Description('Manage video galleries (uploads, YouTube, Facebook).')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case GALLERY_VIDEO = 'gallery_video';

    /*
    |--------------------------------------------------------------------------
    | HOMEPAGE
    |--------------------------------------------------------------------------
    */
    #[Module('Homepage Sections')]
    #[Group('Homepage')]
    #[Description('Arrange homepage blocks and featured slots.')]
    #[Abilities(['access', 'update'])]
    case HOMEPAGE_SECTION = 'homepage_section';

    #[Module('Storefront Appearance')]
    #[Group('Storefront')]
    #[Description('Customize public branding, theme colors, header, footer and hero layout.')]
    #[Abilities(['access', 'update'])]
    case APPEARANCE = 'appearance';

    #[Module('Site Pages')]
    #[Group('Storefront')]
    #[Description('About, Privacy, Terms and other fixed pages linked from the footer.')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case PAGE = 'page';

    /*
    |--------------------------------------------------------------------------
    | MONETIZATION
    |--------------------------------------------------------------------------
    */
    #[Module('Banners')]
    #[Group('Monetization')]
    #[Description('Manage promotional banners by placement.')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case BANNER = 'banner';

    #[Module('Advertisements')]
    #[Group('Monetization')]
    #[Description('Manage custom ad units (image, HTML, script).')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case ADVERTISEMENT = 'advertisement';

    #[Module('Google AdSense')]
    #[Group('Monetization')]
    #[Description('Configure AdSense publisher and slot IDs.')]
    #[Abilities(['access', 'update'])]
    case ADSENSE = 'adsense';

    /*
    |--------------------------------------------------------------------------
    | ENGAGEMENT
    |--------------------------------------------------------------------------
    */
    #[Module('Contact Messages')]
    #[Group('Engagement')]
    #[Description('Read and manage messages sent through the contact form.')]
    #[Abilities(['access', 'update', 'delete'])]
    case CONTACT_MESSAGE = 'contact_message';

    /*
    |--------------------------------------------------------------------------
    | SETTINGS
    |--------------------------------------------------------------------------
    */
    #[Module('Site Settings')]
    #[Group('Settings')]
    #[Description('General site settings, social links and integrations.')]
    #[Abilities(['access', 'update'])]
    case SETTING = 'setting';

    #[Module('SEO')]
    #[Group('Settings')]
    #[Description('Default SEO titles, descriptions and sharing images.')]
    #[Abilities(['access', 'update'])]
    case SEO = 'seo';

    #[Module('Analytics')]
    #[Group('Settings')]
    #[Description('Google Analytics / Tag Manager configuration.')]
    #[Abilities(['access', 'update'])]
    case ANALYTICS = 'analytics';

    #[Module('Languages')]
    #[Group('Settings')]
    #[Description('Add content languages, set the default, and activate, archive or remove them. "Translate" edits interface text.')]
    #[Abilities(['access', 'create', 'update', 'delete', 'translate'])]
    case LANGUAGE = 'language';

    /*
    |--------------------------------------------------------------------------
    | USER MANAGEMENT
    |--------------------------------------------------------------------------
    */
    #[Module('Users')]
    #[Group('User Management')]
    #[Description('Manage newsroom user accounts.')]
    #[Abilities(['access', 'create', 'update', 'password', 'delete'])]
    case USER = 'user';

    #[Module('Roles')]
    #[Group('User Management')]
    #[Description('Manage roles and what each role may do.')]
    #[Abilities(['access', 'create', 'update', 'delete'])]
    case ROLE = 'role';

    /*
    |--------------------------------------------------------------------------
    | AUDIT
    |--------------------------------------------------------------------------
    */
    #[Module('Activity Log')]
    #[Group('Audit')]
    #[Description('View the audit trail of content and settings changes.')]
    #[Abilities(['access'])]
    case ACTIVITY_LOG = 'activity_log';
}
