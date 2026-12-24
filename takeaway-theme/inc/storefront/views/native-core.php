<?php
/** Core checkout and account inside the applied look's existing chrome and hero. */
defined('ABSPATH') || exit;
$screen = $h->args['native_screen'] ?? 'menu';
$branch = (int) TOS_CORE_THEME_BRANCH;
if (TT_Store::reviewing_recipe()) {
    return $h->wrap('<section class="wrap native-core-body"><h1>' . esc_html__('Account preview', 'takeaway-theme') . '</h1><p>' . esc_html__('You are viewing a sample design. Customer accounts and payments are unavailable in this preview.', 'takeaway-theme') . '</p><a class="btn btn--primary" href="' . esc_url($h->url('menu')) . '">' . $h->U('browseAllDishes') . '</a></section>', 'site--sub');
}
$photo = $h->src($h->get('menuPage.hubHero')) ?: $h->src($h->get('menuPage.hero')) ?: $h->src($h->get('home.heroBg')) ?: $h->src($h->get('home.hero'));
if ($screen === 'menu' || $screen === 'meal-deals') {
    $tag = $screen === 'meal-deals' ? 'takeaway_meal_deals' : 'takeaway_os';
    $backdrop = $h->src($h->get('biz.shopImg')) ?: $h->src($h->get('home.heroBg')) ?: $photo;
    ob_start(); ?>
    <div class="wrap menu-landing"><section class="menu-landing-hero native-core-hero" aria-labelledby="menu-hub-title">
        <?php if ($backdrop) : ?><img class="native-core-backdrop" src="<?php echo esc_url($backdrop); ?>" alt="" fetchpriority="high"><?php endif; ?>
        <div class="menu-landing-hero__copy">
            <h1 id="menu-hub-title"><?php echo $h->str('home.title') !== '' ? $h->T('home.title') : $h->e($h->brand['name']); ?></h1>
            <?php echo $h->T('menuPage.lede', 'p', 'menu-landing-hero__lede'); ?>
            <a class="menu-hub-cta native-core-cta" href="#native-order"><?php echo $h->U('browseAllDishes') . $h->arrow(); ?></a>
        </div>
        <?php if ($photo) : ?><div class="menu-landing-hero__stage"><figure class="menu-landing-hero__art"><img src="<?php echo esc_url($photo); ?>" alt="" fetchpriority="high"></figure></div><?php endif; ?>
    </section></div>
    <section class="wrap native-core-body" id="native-order"><?php echo do_shortcode('[' . $tag . ' branch="' . $branch . '"]'); ?></section>
    <?php return $h->wrap((string) ob_get_clean(), 'site--menu-landing');
}
$tag = $screen === 'rewards' ? 'takeaway_rewards' : ($screen === 'driver' ? 'takeaway_os_driver' : 'takeaway_os_account');
$title = $screen === 'rewards' ? __('Rewards', 'takeaway-theme') : ($screen === 'driver' ? __('Driver workspace', 'takeaway-theme') : __('My account', 'takeaway-theme'));
if ($screen !== 'driver' && !empty($h->site['coreLanguage'])) $title = TT_Core_Content::interface_copy($title, $h->site['coreLanguage']);
ob_start(); ?>
<section class="wrap native-core-body">
    <header class="tt-account-banner native-core-banner">
        <?php if ($photo) : ?><img src="<?php echo esc_url($photo); ?>" alt="" fetchpriority="high"><?php endif; ?>
        <div><p><?php echo $h->e($h->brand['name']); ?></p><h1><?php echo esc_html($title); ?></h1></div>
    </header>
    <?php echo do_shortcode('[' . $tag . ' branch="' . $branch . '"]'); ?>
</section>
<?php return $h->wrap((string) ob_get_clean(), 'site--sub');
