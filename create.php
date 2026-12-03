<?php declare(strict_types=1);
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require "config.php";
$conn = mysqli_connect($host, $user, $pass, $db);

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

function createRecipe($conn, $title, $subtitle, $description, $category, $safe_name)
{

    $sql = "INSERT INTO recipes (title, subtitle, description, category, main_image)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "sssss",
        $title,
        $subtitle,
        $description,
        $category,
        $safe_name
    );

    mysqli_stmt_execute($stmt);

    $recipe_id = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);

    return $recipe_id;
}

function createSteps($conn, $recipe_id, $title, $steps)
{
    $sql = "INSERT INTO steps (recipe_id, recipe_title, step_number, instructions) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    foreach ($steps as $index => $step) {
        $step = trim($step);
        if ($step === "") {
            continue;
        }

        $step_number = $index + 1;

        mysqli_stmt_bind_param($stmt, "isis", $recipe_id, $title, $step_number, $step);

        mysqli_stmt_execute($stmt);
    }
    mysqli_stmt_close($stmt);
}

function makeSafeName($title, $folder)
{
    $base = strtolower($title);
    $base = preg_replace('/[^a-z0-9]+/', '-', $base);
    $base = trim($base, '-');
    $base = substr($base, 0, 60);
    if ($base === '') {
        $base = 'recipe';
    }
    $safe_name = $base;
    $counter = 1;
    while (file_exists($folder . '/' . $safe_name)) {
        $safe_name = $base . '-' . $counter;
        $counter++;
    }
    return $safe_name;
}

function uploadRecipeImage($file, $title)
{
    //Check upload error
    if (($file["error"] ?? null) !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Upload failed.");
    }
    //File Size
    $max_bytes = 2 * 1024 * 1024;

    if ($file["size"] > $max_bytes) {
        throw new RuntimeException("File too large.");
    }
    //Validate MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file["tmp_name"]);
    $allowed = ["image/jpeg"];
    if (!in_array($mime, $allowed, true)) {
        throw new RuntimeException("Type not allowed.");
    }

    //Derive file extension
    $ext_map = ["image/jpeg" => "jpg"];
    $ext = $ext_map[$mime];

    //Create safe file names
    $upload_folder = __DIR__ . '/images';
    $safe_name = makeSafeName($title, $upload_folder);
    $recipe_folder = $upload_folder . '/' . $safe_name;
    if (!mkdir($recipe_folder, 0755)) {
        throw new RuntimeException("Could not create recipe folder.");
    }
    $filename = 'dish.' . $ext;
    $target = $recipe_folder . '/' . $filename;
    if (!move_uploaded_file($file["tmp_name"], $target)){
        rmdir($recipe_folder);
        throw new RuntimeException("Could not save file.");
    }
    return 'images/' . $safe_name . '/' . $filename;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $subtitle = trim($_POST["subtitle"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $file = $_FILES["main_image"] ?? [];
    $steps = $_POST["steps"] ?? [];

    try {
        //ChatGPT Written allow list, to verify that users cannot add "Select a Category" as a category in the database
        $allowed_categories = [
            "Chicken",
            "Beef",
            "Pork",
            "Fish & Seafood",
            "Turkey",
            "Vegetarian"
        ];
        if (!in_array($category, $allowed_categories, true)) {
            throw new RuntimeException("Invalid Category");
        }
        //End of ChatGPT Written allow list

        //ChatGPT Written step verification to validate user inputs
        if (!is_array($steps) || count($steps) > 6) {
            throw new RuntimeException("Invalid number of steps");
        }
        if (!array_is_list($steps)) {
            throw new RuntimeException("Invalid step structure.");
        }
        foreach ($steps as $step) {
            if (!is_string($step)) {
                throw new RuntimeException("Invalid step.");
            }
        }
        //End of ChatGPT written step verification

        if ($title === "" || $description === "") {
            throw new RuntimeException("Required fields are missing.");
        }
        $safe_name = uploadRecipeImage($file, $title);
        $recipe_id = createRecipe(
            $conn,
            $title,
            $subtitle,
            $description,
            $category,
            $safe_name
        );
        createSteps($conn, $recipe_id, $title, $steps);
        header("Location: admin.php", true, 303);
        exit;
    } catch (RuntimeException $e) {
        echo htmlspecialchars($e->getMessage());
    }
}



?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Create Recipes </title>
    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="create-page">
    <main class="create-container">
        <div class="create-heading">
            <div>
                <h1>Create a Recipe</h1>
                <p>Fields marked with an asterisk (*) are required.</p>
            </div>
            <a class="button" href="logout.php">Logout</a>
        </div>

        <!-- Form written by ChatGPT -->
        <form class="create-form" action="create.php" method="POST" enctype="multipart/form-data">
            <fieldset class="create-section">
                <legend>Recipe Information</legend>
                <div class="create-field">
                    <label for="title">Recipe Title*</label>
                    <input type="text" name="title" id="title" required>
                </div>
                <div class="create-field">
                    <label for="subtitle">Recipe Subtitle</label>
                    <input type="text" name="subtitle" id="subtitle">
                </div>
                <div class="create-field">
                    <label for="description">Description*</label>
                    <textarea name="description" id="description" rows="5" required></textarea>
                </div>
                <div class="create-field">
                    <label for="category">Category*</label>
                    <select name="category" id="category" required>
                        <option value="">Select a category</option>
                        <option value="Chicken">Chicken</option>
                        <option value="Beef">Beef</option>
                        <option value="Pork">Pork</option>
                        <option value="Fish &amp; Seafood">Fish &amp; Seafood</option>
                        <option value="Turkey">Turkey</option>
                        <option value="Vegetarian">Vegetarian</option>
                    </select>
                </div>
            </fieldset>

            <fieldset class="create-section">
                <legend>Recipe Steps</legend>
                <p class="create-help">Add up to six steps. You can leave unused steps blank.</p>
                <div class="create-steps">
                    <?php for ($i = 1; $i <= 6; $i++) { ?>
                        <div class="create-field create-step">
                            <label for="step_<?php echo $i; ?>">Step <?php echo $i; ?></label>
                            <textarea name="steps[]" id="step_<?php echo $i; ?>" rows="4"></textarea>
                        </div>
                    <?php } ?>
                </div>
            </fieldset>

            <fieldset class="create-section">
                <legend>Recipe Image</legend>
                <div class="create-field">
                    <label for="main_image">Recipe Image*</label>
                    <p class="create-help" id="image-help">JPEG only (.jpg or .jpeg), maximum 2 MB.</p>
                    <input type="file" name="main_image" id="main_image" accept=".jpg,.jpeg" aria-describedby="image-help" required>
                </div>
            </fieldset>

            <div class="create-actions">
                <button class="button" type="submit" name="create_recipe">Create Recipe</button>
                <a href="admin.php">Back to Admin</a>
                <a href="index.php">Back to Home</a>
            </div>
        </form>
        <!-- End of ChatGPT written form -->
    </main>
</body>

</html>
