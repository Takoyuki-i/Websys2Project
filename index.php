<?php
require_once __DIR__ . '/db.php';
$portfolio = portfolio_data($conn);
$profile = $portfolio['profile'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($profile['name']) ?> | Portfolio</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="#home"><?= h($profile['name']) ?></a>
    <nav>
        <a href="#about">About</a>
        <a href="#skills">Skills</a>
        <a href="#works">Works</a>
        <a href="#certificates">Certificates</a>
        <a href="#contact">Contact</a>
    </nav>
</header>

<main>
    <section class="hero" id="home">
        <p class="eyebrow">Hello, I'm</p>
        <h1><?= h($profile['name']) ?></h1>
        <p class="hero-title"><?= h($profile['title']) ?></p>
        <p><?= h($profile['about']) ?></p>
        <a class="button" href="#works">See my work</a>
    </section>

    <section class="section" id="about">
        <h2>About me</h2>
        <p><?= nl2br(h($profile['about'])) ?></p>
        <?php if ($profile['location'] !== ''): ?><p><strong>Location:</strong> <?= h($profile['location']) ?></p><?php endif; ?>
    </section>

    <section class="section alternate" id="skills">
        <h2>Skills</h2>
        <?php if ($portfolio['skills']): ?>
            <div class="card-list">
                <?php foreach ($portfolio['skills'] as $skill): ?>
                    <article class="card"><h3><?= h($skill['name']) ?></h3><?php if ($skill['category'] !== ''): ?><p><?= h($skill['category']) ?></p><?php endif; ?></article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="placeholder">Your skills will appear here after you add them in the admin dashboard.</p>
        <?php endif; ?>
    </section>

    <section class="section" id="works">
        <h2>My works</h2>
        <?php if ($portfolio['works']): ?>
            <div class="works-carousel">
                <div class="carousel-controls">
                    <button type="button" class="carousel-button" data-previous aria-label="Previous work">←</button>
                    <button type="button" class="carousel-button" data-next aria-label="Next work">→</button>
                </div>
                <div class="works-track">
                <?php foreach ($portfolio['works'] as $work): ?>
                    <article class="card">
                        <?php if ($work['image_url'] !== ''): ?><img src="<?= h($work['image_url']) ?>" alt="<?= h($work['title']) ?>" loading="lazy"><?php else: ?><div class="image-placeholder">Work image</div><?php endif; ?>
                        <h3><?= h($work['title']) ?></h3>
                        <p><?= h($work['description']) ?></p>
                        <?php if ($work['project_url'] !== ''): ?><a class="card-link" href="<?= h($work['project_url']) ?>" target="_blank" rel="noopener noreferrer">View project ↗</a><?php endif; ?>
                    </article>
                <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <p class="placeholder">Your projects will appear here. Add your work from the admin dashboard.</p>
        <?php endif; ?>
    </section>

    <section class="section alternate" id="certificates">
        <h2>Certificates</h2>
        <?php if ($portfolio['certificates']): ?>
            <div class="card-list">
                <?php foreach ($portfolio['certificates'] as $certificate): ?>
                    <article class="card">
                        <?php if ($certificate['image_url'] !== ''): ?><img src="<?= h($certificate['image_url']) ?>" alt="<?= h($certificate['title']) ?>" loading="lazy"><?php endif; ?>
                        <h3><?= h($certificate['title']) ?></h3>
                        <p><?= h($certificate['issuer']) ?><?= $certificate['year'] !== '' ? ' · ' . h($certificate['year']) : '' ?></p>
                        <?php if ($certificate['certificate_url'] !== ''): ?><a class="card-link" href="<?= h($certificate['certificate_url']) ?>" target="_blank" rel="noopener noreferrer">View certificate ↗</a><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="placeholder">Your certificates will appear here. Add them from the admin dashboard.</p>
        <?php endif; ?>
    </section>

    <section class="section contact" id="contact">
        <h2>Contact</h2>
        <?php if ($profile['email'] !== ''): ?><p>Email: <a href="mailto:<?= h($profile['email']) ?>"><?= h($profile['email']) ?></a></p><?php endif; ?>
        <?php if ($profile['github_url'] !== ''): ?><p><a href="<?= h($profile['github_url']) ?>" target="_blank" rel="noopener noreferrer">GitHub profile ↗</a></p><?php endif; ?>
    </section>
</main>

<footer><span>© <?= date('Y') ?> <?= h($profile['name']) ?></span><a href="admin/login.php">Admin</a></footer>
<script>
    const worksTrack = document.querySelector('.works-track');
    if (worksTrack) {
        const workCards = Array.from(worksTrack.querySelectorAll('.card'));
        const carouselControls = document.querySelector('.carousel-controls');
        const updateControls = () => {
            carouselControls.hidden = worksTrack.scrollWidth <= worksTrack.clientWidth + 1;
        };
        const currentWork = () => workCards.reduce((closest, card, index) => {
            if (worksTrack.scrollWidth > worksTrack.clientWidth + 1
                && worksTrack.scrollLeft + worksTrack.clientWidth >= worksTrack.scrollWidth - 1) {
                return { index: workCards.length - 1, distance: -1 };
            }
            const distance = Math.abs(card.offsetLeft - worksTrack.scrollLeft);
            return distance < closest.distance ? { index, distance } : closest;
        }, { index: 0, distance: Infinity }).index;

        updateControls();
        window.addEventListener('resize', updateControls);
        document.querySelector('[data-next]').addEventListener('click', () => {
            const next = (currentWork() + 1) % workCards.length;
            worksTrack.scrollTo({ left: workCards[next].offsetLeft, behavior: 'smooth' });
        });
        document.querySelector('[data-previous]').addEventListener('click', () => {
            const previous = (currentWork() - 1 + workCards.length) % workCards.length;
            worksTrack.scrollTo({ left: workCards[previous].offsetLeft, behavior: 'smooth' });
        });
    }
</script>
</body>
</html>
