# Plandalf for ILIAS

Add a Buy button, inline Checkout or Deadline timer in the ILIAS page editor. Buying does not enrol a learner. The seller needs a Plandalf account. Free for your first $2k in sales.

Setup guide with screenshots: https://plandalf.com/docs/websites/ilias

## Install on ILIAS 11

Download [1.0.0](https://github.com/plandalf/PlandalfPageComponent/releases/download/v1.0.0/PlandalfPageComponent-1.0.0.zip). From the ILIAS root, run the following as the installation owner.

    dest=public/Customizing/global/plugins/Services/COPage/PageComponent/PlandalfPageComponent
    mkdir -p "$dest"
    unzip -o /path/to/PlandalfPageComponent-1.0.0.zip -d "$dest"
    composer dump-autoload

Keep the directory name and capitalisation. Allow Composer scripts to rebuild the plugin and controller lists. In Administration > Extending ILIAS > Plugins, use the PlandalfPageComponent actions to install and activate. Use Configure to enter your Plandalf host and choose a default mode. Deadline timers need your shop's own host.

For Test, add your site's address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account. Without both the checkout is live even when you choose Test.

## Use

Edit a Content Page, container page or ILIAS learning module page. Choose Insert Plandalf Checkout or Deadline timer. Choose an element, paste the Checkout link or enter the Timer slug, set the button text and options, then save. Put it in the main page flow outside collapsed sections. The same placement serves mobile and desktop. For public sales check read access with a signed-out visitor.

On display and preview pages with a Plandalf element the browser loads /js/plandalf-sdk.js asynchronously once from the configured HTTPS Plandalf host. Load on every page also requests it on standard Global Screen pages without elements. No API key or account data is stored. Review the [content security policy list](https://plandalf.com/docs/help/troubleshooting#csp) if your web server sets a policy.

## Remove

Deactivate and uninstall through Administration > Extending ILIAS > Plugins before removing the plugin directory. Run `composer dump-autoload` again, purge HTTP and proxy page caches, then reload. Existing elements render blank to readers. Remove them before uninstalling if you want to clean up the editor too.

Tested with ILIAS 11.8 and PHP 8.4. GPL-3.0-only.
