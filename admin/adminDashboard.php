<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';
require_admin();

$error = '';

function form_value(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function form_id(): int
{
    $value = $_POST['id'] ?? '';
    $id = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
    return $id !== false && $id > 0 ? $id : 0;
}

function valid_link(string $url): bool
{
    if ($url === '') {
        return true;
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return filter_var($url, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true);
}

function valid_image(string $path): bool
{
    if ($path === '' || valid_link($path)) {
        return true;
    }

    return str_starts_with($path, 'images/')
        && !str_contains($path, '..')
        && !str_contains($path, '\\')
        && preg_match('/^[A-Za-z0-9._\/-]+\.(jpg|jpeg|png|gif|webp)$/i', $path) === 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf()) {
        $error = 'Please refresh the page and try again.';
    } else {
        $action = form_value('action');

        if ($action === 'logout') {
            session_unset();
            session_destroy();
            header('Location: login.php');
            exit;
        } elseif ($action === 'save_profile') {
            $name = form_value('name');
            $title = form_value('title');
            $about = form_value('about');
            $location = form_value('location');
            $email = form_value('email');
            $github = form_value('github_url');

            if ($name === '' || $title === '') {
                $error = 'Name and title are required.';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid email address.';
            } elseif (!valid_link($github)) {
                $error = 'GitHub must be a valid HTTP or HTTPS link.';
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO portfolio_profile (id, name, title, about, location, email, github_url)
                     VALUES (1, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE name = VALUES(name), title = VALUES(title), about = VALUES(about),
                     location = VALUES(location), email = VALUES(email), github_url = VALUES(github_url)'
                );
                $stmt->bind_param('ssssss', $name, $title, $about, $location, $email, $github);
                $stmt->execute();
            }
        } elseif (in_array($action, ['add_work', 'edit_work', 'delete_work'], true)) {
            $id = form_id();
            if ($action === 'delete_work' && $id > 0) {
                $stmt = $conn->prepare('DELETE FROM portfolio_works WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
            } else {
                $title = form_value('title');
                $description = form_value('description');
                $image = form_value('image_url');
                $link = form_value('project_url');
                if ($title === '') {
                    $error = 'Project title is required.';
                } elseif (!valid_image($image) || !valid_link($link)) {
                    $error = 'Project links must use http:// or https://.';
                } elseif ($action === 'add_work') {
                    $stmt = $conn->prepare('INSERT INTO portfolio_works (title, description, image_url, project_url) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('ssss', $title, $description, $image, $link);
                    $stmt->execute();
                } elseif ($id > 0) {
                    $stmt = $conn->prepare('UPDATE portfolio_works SET title = ?, description = ?, image_url = ?, project_url = ? WHERE id = ?');
                    $stmt->bind_param('ssssi', $title, $description, $image, $link, $id);
                    $stmt->execute();
                } else {
                    $error = 'Project not found.';
                }
            }
        } elseif (in_array($action, ['add_certificate', 'edit_certificate', 'delete_certificate'], true)) {
            $id = form_id();
            if ($action === 'delete_certificate' && $id > 0) {
                $stmt = $conn->prepare('DELETE FROM portfolio_certificates WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
            } else {
                $title = form_value('title');
                $issuer = form_value('issuer');
                $year = form_value('year');
                $image = form_value('image_url');
                $link = form_value('certificate_url');
                if ($title === '') {
                    $error = 'Certificate name is required.';
                } elseif (!valid_image($image) || !valid_link($link)) {
                    $error = 'Certificate links must use http:// or https://.';
                } elseif ($action === 'add_certificate') {
                    $stmt = $conn->prepare('INSERT INTO portfolio_certificates (title, issuer, year, image_url, certificate_url) VALUES (?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssss', $title, $issuer, $year, $image, $link);
                    $stmt->execute();
                } elseif ($id > 0) {
                    $stmt = $conn->prepare('UPDATE portfolio_certificates SET title = ?, issuer = ?, year = ?, image_url = ?, certificate_url = ? WHERE id = ?');
                    $stmt->bind_param('sssssi', $title, $issuer, $year, $image, $link, $id);
                    $stmt->execute();
                } else {
                    $error = 'Certificate not found.';
                }
            }
        } elseif (in_array($action, ['add_skill', 'edit_skill', 'delete_skill'], true)) {
            $id = form_id();
            if ($action === 'delete_skill' && $id > 0) {
                $stmt = $conn->prepare('DELETE FROM portfolio_skills WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
            } else {
                $name = form_value('name');
                $category = form_value('category');
                if ($name === '') {
                    $error = 'Skill name is required.';
                } elseif ($action === 'add_skill') {
                    $stmt = $conn->prepare('INSERT INTO portfolio_skills (name, category) VALUES (?, ?)');
                    $stmt->bind_param('ss', $name, $category);
                    $stmt->execute();
                } elseif ($id > 0) {
                    $stmt = $conn->prepare('UPDATE portfolio_skills SET name = ?, category = ? WHERE id = ?');
                    $stmt->bind_param('ssi', $name, $category, $id);
                    $stmt->execute();
                } else {
                    $error = 'Skill not found.';
                }
            }
        } else {
            $error = 'That action is not available.';
        }

        if ($error === '') {
            header('Location: adminDashboard.php?saved=1');
            exit;
        }
    }
}

$portfolio = portfolio_data($conn);
$profile = $portfolio['profile'];
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portfolio Dashboard</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<header class="admin-header">
    <a href="../index.php">My Portfolio</a>
    <div><a href="../index.php" target="_blank" rel="noopener noreferrer">View site</a>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="logout">
            <button type="submit">Log out</button>
        </form>
    </div>
</header>

<main class="admin-main">
    <h1>Admin Dashboard</h1>
    <p>Update your profile and portfolio content here.</p>
    <?php if ($error !== ''): ?><p class="message error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if (isset($_GET['saved'])): ?><p class="message success">Changes saved.</p><?php endif; ?>

    <section class="admin-section" id="profile">
        <h2>Personal information</h2>
        <form method="post" class="admin-form">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="save_profile">
            <label>Name <input name="name" maxlength="100" value="<?= h($profile['name']) ?>" required></label>
            <label>Title <input name="title" maxlength="180" value="<?= h($profile['title']) ?>" required></label>
            <label>About you <textarea name="about" rows="4"><?= h($profile['about']) ?></textarea></label>
            <label>Location <input name="location" maxlength="120" value="<?= h($profile['location']) ?>"></label>
            <label>Email <input type="email" name="email" maxlength="190" value="<?= h($profile['email']) ?>"></label>
            <label>GitHub URL <input type="url" name="github_url" maxlength="500" value="<?= h($profile['github_url']) ?>"></label>
            <button type="submit">Save personal information</button>
        </form>
    </section>

    <section class="admin-section" id="works">
        <h2>Works</h2>
        <form method="post" class="admin-form add-form">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="add_work">
            <h3>Add a work</h3>
            <label>Title <input name="title" maxlength="160" required></label>
            <label>Description <textarea name="description" rows="3"></textarea></label>
            <label>Image path or URL <input type="text" name="image_url" maxlength="500" placeholder="images/project.jpg"></label>
            <p class="help-text">Save local images in the project's images folder.</p>
            <label>Project URL <input type="url" name="project_url" maxlength="500"></label>
            <button type="submit">Add work</button>
        </form>
        <?php foreach ($portfolio['works'] as $work): ?>
            <div class="record">
                <form method="post" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="edit_work"><input type="hidden" name="id" value="<?= (int) $work['id'] ?>">
                    <label>Title <input name="title" maxlength="160" value="<?= h($work['title']) ?>" required></label>
                    <label>Description <textarea name="description" rows="3"><?= h($work['description']) ?></textarea></label>
                    <label>Image path or URL <input type="text" name="image_url" maxlength="500" value="<?= h($work['image_url']) ?>"></label>
                    <label>Project URL <input type="url" name="project_url" maxlength="500" value="<?= h($work['project_url']) ?>"></label>
                    <button type="submit">Save work</button>
                </form>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="delete_work"><input type="hidden" name="id" value="<?= (int) $work['id'] ?>">
                    <button class="delete-button" type="submit">Delete work</button>
                </form>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="admin-section" id="certificates">
        <h2>Certificates</h2>
        <form method="post" class="admin-form add-form">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="add_certificate">
            <h3>Add a certificate</h3>
            <label>Name <input name="title" maxlength="160" required></label>
            <label>Issuer <input name="issuer" maxlength="160"></label>
            <label>Year <input name="year" maxlength="20"></label>
            <label>Image path or URL <input type="text" name="image_url" maxlength="500" placeholder="images/certificate.jpg"></label>
            <p class="help-text">Save local images in the project's images folder.</p>
            <label>Certificate URL <input type="url" name="certificate_url" maxlength="500"></label>
            <button type="submit">Add certificate</button>
        </form>
        <?php foreach ($portfolio['certificates'] as $certificate): ?>
            <div class="record">
                <form method="post" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="edit_certificate"><input type="hidden" name="id" value="<?= (int) $certificate['id'] ?>">
                    <label>Name <input name="title" maxlength="160" value="<?= h($certificate['title']) ?>" required></label>
                    <label>Issuer <input name="issuer" maxlength="160" value="<?= h($certificate['issuer']) ?>"></label>
                    <label>Year <input name="year" maxlength="20" value="<?= h($certificate['year']) ?>"></label>
                    <label>Image path or URL <input type="text" name="image_url" maxlength="500" value="<?= h($certificate['image_url']) ?>"></label>
                    <label>Certificate URL <input type="url" name="certificate_url" maxlength="500" value="<?= h($certificate['certificate_url']) ?>"></label>
                    <button type="submit">Save certificate</button>
                </form>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="delete_certificate"><input type="hidden" name="id" value="<?= (int) $certificate['id'] ?>">
                    <button class="delete-button" type="submit">Delete certificate</button>
                </form>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="admin-section" id="skills">
        <h2>Skills</h2>
        <form method="post" class="admin-form add-form">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="add_skill">
            <h3>Add a skill</h3>
            <label>Skill name <input name="name" maxlength="120" required></label>
            <label>Category <input name="category" maxlength="120"></label>
            <button type="submit">Add skill</button>
        </form>
        <?php foreach ($portfolio['skills'] as $skill): ?>
            <div class="record">
                <form method="post" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="edit_skill"><input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">
                    <label>Skill name <input name="name" maxlength="120" value="<?= h($skill['name']) ?>" required></label>
                    <label>Category <input name="category" maxlength="120" value="<?= h($skill['category']) ?>"></label>
                    <button type="submit">Save skill</button>
                </form>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>"><input type="hidden" name="action" value="delete_skill"><input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">
                    <button class="delete-button" type="submit">Delete skill</button>
                </form>
            </div>
        <?php endforeach; ?>
    </section>
</main>
</body>
</html>
