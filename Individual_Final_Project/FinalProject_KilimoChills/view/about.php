<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 *
 * Independently developed:
 * About page layout
 * Founders' information and photos, first deployment photo
 *I developed this part independently because it had business content and figures from the business plan submitted by the business owner
 */
// About page: what we do, our story, the team and awards
$pageTitle = "About KilimoChills";
$activePage = "about";
require_once __DIR__ . "/layout/header.php";

$awards = [];
foreach (lines_to_list($siteContent['awards'] ?? '') as $line) {
    $parts = array_map('trim', explode('|', $line, 2));
    $awards[] = ['name' => $parts[0], 'note' => $parts[1] ?? ''];
}
$team = [
    ['name' => $siteContent['team_1_name'] ?? '', 'role' => $siteContent['team_1_role'] ?? '', 'bio' => $siteContent['team_1_bio'] ?? '', 'photo' => 'team_tracy'],
    ['name' => $siteContent['team_2_name'] ?? '', 'role' => $siteContent['team_2_role'] ?? '', 'bio' => $siteContent['team_2_bio'] ?? '', 'photo' => 'team_ines'],
];
?>

<main>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">About KilimoChills</span>
            <h1>Cold storage built for the way Kenyan markets work</h1>
            <p><?php echo e($siteContent['about_intro'] ?? ''); ?></p>
        </div>
    </section>

    <section class="section">
        <div class="container grid-4">
            <div class="card card-flat"><div class="icon-badge amber"><?php echo icon('sun'); ?></div><h3>Solar-powered</h3><p>Runs on the sun, so it keeps cooling when the grid fails and never adds a power bill.</p></div>
            <div class="card card-flat"><div class="icon-badge"><?php echo icon('users'); ?></div><h3>Shared</h3><p>One unit serves a whole market: vendors rent only the space they need.</p></div>
            <div class="card card-flat"><div class="icon-badge green"><?php echo icon('phone'); ?></div><h3>Pay as you go</h3><p>Vendors pay per crate, per day through M-Pesa, no big upfront cost.</p></div>
            <div class="card card-flat"><div class="icon-badge navy"><?php echo icon('map'); ?></div><h3>Built for Kenya</h3><p>Designed for informal urban markets, with a franchise model launching in 2027.</p></div>
        </div>
    </section>

    <section class="section section-grey">
        <div class="container split">
            <div>
                <span class="kicker">Our story</span>
                <h2 class="mb-2" style="font-size:clamp(1.6rem,3vw,2.2rem);">Started in the market aisles</h2>
                <p class="text-muted"><?php echo nl2br(e($siteContent['founding_story'] ?? '')); ?></p>
            </div>
            <div class="photo"><img src="<?php echo site_image('unit'); ?>" alt="The first KilimoChills solar cold storage unit, deployed"></div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <span class="kicker">The team</span>
                <h2>The founders behind KilimoChills</h2>
            </div>
            <div class="team">
                <?php foreach ($team as $m): ?>
                    <div class="card member">
                        <div class="avatar"><img src="<?php echo site_image($m['photo']); ?>" alt="<?php echo e($m['name']); ?>"></div>
                        <div>
                            <h3><?php echo e($m['name']); ?></h3>
                            <span class="role"><?php echo e($m['role']); ?></span>
                            <p><?php echo e($m['bio']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php if ($awards): ?>
    <section class="section section-grey" id="awards">
        <div class="container">
            <div class="section-head">
                <span class="kicker">Press &amp; awards</span>
                <h2>Recognition</h2>
                <p>Competitions and programmes that have backed KilimoChills.</p>
            </div>
            <div class="awards">
                <?php foreach ($awards as $a): ?>
                    <div class="award">
                        <div class="medal"><?php echo icon('badge'); ?></div>
                        <div><strong><?php echo e($a['name']); ?></strong><?php if ($a['note']): ?><span><?php echo e($a['note']); ?></span><?php endif; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="section">
        <div class="container">
            <div class="cta-band">
                <div><h2>Want to bring KilimoChills to your market?</h2><p>Explore the franchise or talk to us about partnering.</p></div>
                <div class="hero-actions">
                    <a href="franchise.php" class="btn btn-light btn-lg">Become a franchisee</a>
                    <a href="partners.php" class="btn btn-ghost btn-lg">Partner with us</a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . "/layout/footer.php"; ?>
