=== Takasworks AI Article Writer ===
Contributors: takasworks
Tags: ai, gemini, chatgpt, claude, content generator
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Write blog post drafts with Gemini, ChatGPT or Claude: title, headings, table of contents, featured photo and SEO description in one click.

== Description ==

Type a topic, press one button, and get a ready-to-edit blog post draft written by the AI you choose: Google Gemini, OpenAI (ChatGPT) or Anthropic (Claude).

* **Article in your site's language** – written in the language your site uses (Japanese, English and many more), in plain words with concrete examples.
* **Table of contents** – added automatically from the article's headings.
* **Featured image** – a matching free photo from Unsplash or Pexels, saved to the Media Library with the photographer credit as its caption.
* **SEO description and focus keyword** – saved for Yoast SEO, Rank Math or SEOPress. With no SEO plugin, the plugin prints the meta description itself.
* **Category chosen by the AI (optional)** – the AI picks the best fit from your existing categories. When none fits, it suggests a new one, which is created only when you confirm it.
* **Your writing style** – set the readers, tone, length and your own rules once.
* **Safe by default** – articles are saved as drafts so you can check them before publishing.
* **WordPress AI Client support** – on WordPress 7.0 or later you can use the AI services connected in Settings > Connectors, with no API key in this plugin.
* **Choose the AI and model** – switch between Gemini, ChatGPT and Claude, and pick any model your API key can use.
* **Keeps working when the AI is busy** – retries automatically and can switch to a backup model.

You need your own API key for the AI you use (Google AI Studio, OpenAI Platform or Claude Console). Unsplash / Pexels keys are optional.

= Please use it responsibly =

AI can be wrong. Check facts before publishing, and do not use the plugin to copy or rewrite other people's work. You are responsible for what you publish.

= For developers =

Filters and actions: `twaw_request`, `twaw_prompt`, `twaw_post_content`, `twaw_post_args`, `twaw_after_generate`, `twaw_write_form_rows`, `twaw_generate_capability`, `twaw_article_language`, `twaw_toc_html`, `twaw_category_candidates`, `twaw_category_limit`, `twaw_category_result`. You can also set keys in wp-config.php: `TWAW_GEMINI_API_KEY`, `TWAW_OPENAI_API_KEY`, `TWAW_CLAUDE_API_KEY`.

== External services ==

This plugin connects to the following services only when you write an article or open the Settings screen. Only the AI service you selected is used for writing.

**WordPress AI Client** (when "WordPress AI" is selected, WordPress 7.0+) – the article request (same data as below, without an API key from this plugin) is sent through WordPress to the AI service an administrator connected in Settings > Connectors. That service's terms and privacy policy apply.

**Google Gemini API** (when Gemini is selected) – to write the article. Sent: your topic, your writing settings (site name, readers, tone, length, extra rules), the site language and your API key. With "Let the AI choose" for the category, the names of your categories too (except the ones you excluded). When a key is saved, opening the Settings screen also asks which models the key can use. Terms: https://ai.google.dev/gemini-api/terms Privacy: https://policies.google.com/privacy

**OpenAI API** (when ChatGPT is selected) – same data and purpose as above. Terms: https://openai.com/policies/terms-of-use/ Privacy: https://openai.com/policies/privacy-policy/

**Anthropic Claude API** (when Claude is selected) – same data and purpose as above. Terms: https://www.anthropic.com/legal/commercial-terms Privacy: https://www.anthropic.com/legal/privacy

**Unsplash API** (optional, when an Unsplash key is set and a featured image is requested) – to search and download a photo. Sent: a few English search words made from the article, and your key. Terms: https://unsplash.com/api-terms Privacy: https://unsplash.com/privacy

**Pexels API** (optional, when a Pexels key is set and Unsplash found no photo) – to search and download a photo. Sent: the same search words and your key. Terms: https://www.pexels.com/terms-of-service/ Privacy: https://www.pexels.com/privacy-policy/

== Installation ==

1. Install and activate the plugin.
2. Go to **AI Writer > Settings**, choose Gemini, ChatGPT or Claude, and paste its API key.
3. Optional: add an Unsplash Access Key and/or a Pexels API key for featured images.
4. Go to **AI Writer > Write an article**, type a topic and press **Write the article**.

== Frequently Asked Questions ==

= Does it cost money? =

The plugin is free. The AI services charge for what you use (Gemini has a free tier); Unsplash and Pexels are free with limits. Check each service's site.

= Which language are articles written in? =

The language of your site (Settings > General > Site Language).

= Is the article published right away? =

Only if you choose "Publish now". The default is a draft. AI can make mistakes, so please read the article before publishing.

= Where is my API key stored? =

In the WordPress options table. For extra safety, define the key in wp-config.php instead (see "For developers").

== Screenshots ==

1. Write an article: type a topic, choose the category option and press one button.
2. A generated article with a table of contents and a featured image.
3. Settings: choose Gemini, ChatGPT, Claude or WordPress AI, and the model.
4. Settings: readers, tone, length, your own rules, English slugs and AI category choice.

== Changelog ==

= 1.2.0 =
* New: "Let the AI choose" for the category. The AI picks one of your existing categories in the same request as the article. Off by default.
* When no category fits, the article goes to a category you set, and a new category is suggested on the Write screen. It is created only when you confirm it. Names that differ only in width, case, spaces or hyphens use the existing category.
* You can exclude categories the AI must not choose.

= 1.1.1 =
* Extra rules no longer make articles short or simple: they are sent as additions to the main rules, and the AI keeps the full length and detail unless a rule asks otherwise.

= 1.1.0 =
* New: a short English slug (URL name) for each post, made by the AI (on by default; Settings > New articles). Japanese URLs no longer turn into long encoded strings.

= 1.0.9 =
* After an article is written, the notice shows which AI and model wrote it, and warns when the backup model was used.
* Default Gemini backup model is now gemini-pro-latest (was gemini-flash-lite-latest).

= 1.0.8 =
* Plugin name is now "Takasworks AI Article Writer" (was "TW AI Article Writer"). Settings are kept.

= 1.0.7 =
* When the AI account has no credits left, show a clear message with a link to the billing page instead of "busy", and do not retry.

= 1.0.6 =
* Default OpenAI model is now gpt-6.1-terra (OpenAI shut down gpt-5, gpt-5-mini and gpt-5-nano on 2026-12-11). Saved retired model names are swapped for their successors.
* When a model no longer exists, the backup model and then the default model are tried, and the working one is saved.

= 1.0.5 =
* Supports the WordPress AI Client (WordPress 7.0+): choose "WordPress AI" to use the AI services set up in Settings > Connectors, with no API key in this plugin.

= 1.0.4 =
* When the AI service is busy (HTTP 429/5xx), the plugin waits and tries again, then uses an optional backup model. Clearer message.

= 1.0.3 =
* Keys from an older private version are now carried over even if settings were already saved.

= 1.0.2 =
* Menu position and form handling tidied up.

= 1.0.1 =
* Model lists: image-only models are no longer suggested for writing. Clearer help for switching to new models.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
