<?php declare(strict_types=1);
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require "config.php";
$conn = mysqli_connect($host, $user, $pass, $db);

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$recipe_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$recipe_id || $recipe_id < 1) {
    header("Location: admin.php");
    exit;
}

function getRecipe($conn, $recipe_id){
    $sql = "SELECT * FROM recipes WHERE recipe_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $recipe_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $recipe = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $recipe;
}
function getSteps($conn, $recipe_id)
{
    $sql = "SELECT * FROM steps WHERE recipe_id = ? ORDER BY step_number";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $recipe_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $steps = [];
    while ($step = mysqli_fetch_assoc($result)) {
        $steps[$step["step_number"]] = $step["instructions"];
    }
    mysqli_stmt_close($stmt);
    return $steps;
}

$recipe = getRecipe($conn, $recipe_id);

if (!$recipe) {
    header("Location: admin.php");
    exit;
}

$steps = getSteps($conn, $recipe_id);


function updateRecipe($conn, $recipe_id, $title, $subtitle, $description, $category)
{

    $sql = "UPDATE recipes SET title = ?, subtitle = ?, description = ?, category = ? WHERE recipe_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ssssi",
        $title,
        $subtitle,
        $description,
        $category,
        $recipe_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function updateSteps($conn, $recipe_id, $title, $steps){
    $existing_steps = getSteps($conn, $recipe_id);
    foreach ($steps as $index => $step){
        $step = trim($step);
        $step_number = $index + 1;
        $step_exists = array_key_exists($step_number, $existing_steps);
        if($step_exists && $step !== ""){
            $sql = "UPDATE steps SET recipe_title = ?, instructions = ? WHERE recipe_id = ? AND step_number = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "ssii",
                $title,
                $step,
                $recipe_id,
                $step_number
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }else if (!$step_exists && $step !==''){
            $sql = "INSERT INTO steps (recipe_id, recipe_title, step_number, instructions) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "isis",
                $recipe_id,
                $title,
                $step_number,
                $step
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }else if ($step_exists && $step === ""){
            $sql = "DELETE FROM steps WHERE recipe_id = ? AND step_number = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $recipe_id,
                $step_number
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

function updateRecipeImage($file, $current_image){
    //Check if new image was uploaded
    if(($file["error"] ?? null) === UPLOAD_ERR_NO_FILE){
        return $current_image;
    }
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

    //Validate existing path
    if(!preg_match('~\Aimages/[a-z0-9-]+/dish\.jpg\z~', $current_image)){
        throw new RuntimeException("Invalid image path.");
    }
    //Constrict destination path
    $target = __DIR__ . '/' . $current_image;
    if(!is_dir(dirname($target))){
        throw new RuntimeException("Recipe image folder does not exist.");
    }
    //Replace image
    if(!move_uploaded_file($file["tmp_name"], $target)){
        throw new RuntimeException("Could not replace image.");
    }
    return $current_image;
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
        updateRecipeImage($file, $recipe["main_image"]);
        updateRecipe(
            $conn,
            $recipe_id,
            $title,
            $subtitle,
            $description,
            $category
        );
        updateSteps($conn, $recipe_id, $title, $steps);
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
    <title> Edit Recipes </title>
    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="create-page">
    <main class="create-container">
        <div class="create-heading">
            <div>
                <h1>Edit a Recipe</h1>
                <p>Fields marked with an asterisk (*) are required.</p>
            </div>
            <a class="button" href="logout.php">Logout</a>
        </div>

        <!-- Form written by ChatGPT -->
        <form class="create-form" action="edit.php?id=<?php echo (int) $recipe_id; ?>" method="POST" enctype="multipart/form-data">
            <fieldset class="create-section">
                <legend>Recipe Information</legend>
                <div class="create-field">
                    <label for="title">Recipe Title*</label>
                    <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($recipe["title"]); ?>" required>
                </div>
                <div class="create-field">
                    <label for="subtitle">Recipe Subtitle</label>
                    <input type="text" name="subtitle" id="subtitle" value="<?php echo htmlspecialchars($recipe["subtitle"] ?? "");?>">
                </div>
                <div class="create-field">
                    <label for="description">Description*</label>
                    <textarea name="description" id="description" rows="5" required><?php echo htmlspecialchars($recipe["description"]); ?></textarea>
                </div>
                <div class="create-field">
                    <label for="category">Category*</label>
                    <select name="category" id="category" required>
                        <option value="">Select a category</option>
                        <?php
                        $categories = ["Chicken", "Beef", "Pork", "Fish & Seafood", "Turkey", "Vegetarian"];
                        foreach($categories as $category){ ?>
                            <option value="<?php echo htmlspecialchars($category); ?>"
                            <?php if ($recipe["category"] === $category){
                                echo "selected";
                            }?>>
                            <?php echo htmlspecialchars($category); ?>
                            </option>
                        <?php } ?>   
                    </select>
                </div>
            </fieldset>

            <fieldset class="create-section">
                <legend>Recipe Steps</legend>
                <p class="create-help">Edit up to six steps. You can leave unused steps blank.</p>
                <div class="create-steps">
                    <?php for ($i = 1; $i <= 6; $i++) { ?>
                        <div class="create-field create-step">
                            <label for="step_<?php echo $i; ?>">Step <?php echo $i; ?></label>
                            <textarea name="steps[]" id="step_<?php echo $i; ?>" rows="4"><?php echo htmlspecialchars($steps[$i] ?? "");?></textarea>
                        </div>
                    <?php } ?>
                </div>
            </fieldset>

            <fieldset class="create-section">
                <legend>Recipe Image</legend>
                <img class="current-recipe-image" src="<?php echo htmlspecialchars($recipe["main_image"]); ?>" alt="<?php echo htmlspecialchars($recipe["title"]);?>">
                <div class="create-field">
                    <label for="main_image">Recipe Image*</label>
                    <p class="create-help" id="image-help">JPEG only (.jpg or .jpeg), maximum 2 MB.</p>
                    <input type="file" name="main_image" id="main_image" accept=".jpg,.jpeg"
                        aria-describedby="image-help">
                </div>
            </fieldset>

            <div class="create-actions">
                <button class="button" type="submit" name="edit_recipe">Save Changes</button>
                <a href="admin.php">Back to Admin</a>
                <a href="index.php">Back to Home</a>
            </div>
        </form>
        <!-- End of ChatGPT written form -->
    </main>
</body>

</html>