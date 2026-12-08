=== Ladybot ===
Contributors: mentiongroup
Tags: ai crawlers, bots, gptbot, seo, ai search
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See which AI and search crawlers read your site, live. Show visitors a friendly ladybug badge. No cookies, no visitor tracking.

== Description ==

AI assistants and search engines send crawlers to read your site before they answer questions about it. Most analytics never show them, because crawlers don't run JavaScript.

Ladybot counts them on your server, by the name each crawler announces (GPTBot, ClaudeBot, PerplexityBot, Googlebot, Bingbot and 30-plus others), and shows you a live card under Tools > Ladybot.

Turn on the ladybug badge and your visitors can see it too. Each spot on the ladybug is one crawler seen in the last 12 hours.

* Install, click Connect, done
* No cookies, nothing recorded about human visitors
* Never slows pages for people: only crawler requests are counted
* Made by Mention Group. Your counts join The Crawler Report at mention.report, a public view of which crawlers are reading the web

Crawler names come from the user agent each crawler sends. A bot can claim to be someone else, so the card shows what crawlers say they are.

== External services ==

This plugin connects to The Crawler Report service, run by Mention Group, so your crawler counts can be stored and shown.

* When you click Connect: your site's domain, a private key the plugin generates, and the email you enter (optional) are sent to https://dpgtmyyjgoootvymkznz.supabase.co/functions/v1/crawler-register. The service then requests https://yourdomain/.well-known/crawler-report.txt (or /?crawler_report_verify=1) to confirm you own the site.
* After connecting, each request from a known crawler sends your domain, your key and the crawler's name to https://dpgtmyyjgoootvymkznz.supabase.co/rest/v1/rpc/crawler_hit_k. No visitor IP addresses, cookies or personal data are sent.
* The admin card, and the public badge if you turn it on, load https://mention.report/crawlers/widget.js, which reads your site's crawler counts from https://mention.report/api/crawlers.

Privacy policy: https://mentiongroup.com/privacy/

== Disclaimer ==

Ladybot and The Crawler Report are provided as is, without warranty of any kind. Crawler names are reported by the bots themselves and may be wrong or faked, so counts can be incomplete or inaccurate. Mention Group is not responsible for decisions made using this data, or for any effect on your site, its performance or its search visibility. Use at your own risk.

== Installation ==

1. Upload and activate the plugin.
2. Go to Tools > Ladybot and click Connect.
3. Optional: tick "Show the ladybug badge to visitors".

== Frequently Asked Questions ==

= Does this work with page caching? =

Cached pages served without running WordPress are not counted, so busy cached sites will see fewer visits than really happened.

= What does Disconnect do? =

It stops sending anything right away. Deleting the plugin removes its settings.

== Changelog ==

= 1.0.1 =
* The ownership file is only served during the Connect check, never afterward.
* Disconnect now discards the site key.
* Added disclaimer.

= 1.0.0 =
* First release.
