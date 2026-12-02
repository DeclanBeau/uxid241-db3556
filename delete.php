<?php declare(strict_types=1);
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require "config.php";
$conn = mysqli_connect($host, $user, $pass, $db);

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    http_response_code(405);
    exit("Method not allowed.");
}

//ChatGPT generated token validation to ensure that other sites from a browser an administrator is logged in on cannot delete recipes
$token = $_POST["csrf_token"] ?? "";

if(
    !isset($_SESSION["csrf_token"]) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)
){
    http_response_code(403);
    exit("Invalid Request");
}

$recipe_id = filter_input(INPUT_POST, "recipe_id", FILTER_VALIDATE_INT);
if(!$recipe_id || $recipe_id < 1){
    http_response_code(400);
    exit("Invalid recipe ID.");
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

function deleteRecipe($conn, $recipe_id){
    mysqli_begin_transaction($conn);
    try{
        //Delete Recipe Steps
        $sql = "DELETE FROM steps WHERE recipe_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $recipe_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        //Delete recipe
        $sql = "DELETE FROM recipes WHERE recipe_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $recipe_id);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) !== 1){
            mysqli_stmt_close($stmt);
            throw new RuntimeException("Recipe could not be deleted.");
        }
        mysqli_stmt_close($stmt);
        //Commit db changes
        mysqli_commit($conn);
    } catch (Throwable $e){
        mysqli_rollback($conn);
        throw $e; 
    }
}

function resetAutoIncrement($conn){
    $sql = "SELECT MAX(recipe_id) AS max_id FROM recipes";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    $next_id = (int) $row["max_id"] + 1;
    $sql = "ALTER TABLE recipes AUTO_INCREMENT = $next_id";
    mysqli_query($conn, $sql);
}

function deleteRecipeImages($current_image){
    //Validate Image Path
    if (!preg_match('~\Aimages/[a-z0-9-]+/dish\.jpg\z~', $current_image)){
        throw new RuntimeException("Invalid image path.");
    }
    //Retreive recipe folder
    $recipe_folder = __DIR__ . '/' . dirname($current_image);
    if(is_link($recipe_folder)){
        throw new RuntimeException("Invalid recipe folder.");
    }
    if(!is_dir($recipe_folder)){
        return;
    }
    //Verify location
    $images_root = realpath(__DIR__ . '/images');
    $recipe_folder = realpath($recipe_folder);
    if($images_root === false || $recipe_folder === false || dirname($recipe_folder) !== $images_root){
        throw new RuntimeException("Invalid recipe folder.");
    }
    //Retreive contents
    $files = scandir($recipe_folder);
    if($files === false){
        throw new RuntimeException("Could not read recipe folder.");
    }
    //Validate before deleting
    foreach($files as $file){
        if($file === "." || $file === ".."){
            continue;
        }
        $file_path = $recipe_folder . '/' . $file;
        if(is_link($file_path) || !is_file($file_path) || !preg_match('/\.(jpg|jpeg|png|webp)$/i', $file)){
            throw new RuntimeException("Unexpected file in recipe folder.");
        }
    }
    //Delete images
    foreach($files as $file){
        if($file === "." || $file === ".."){
            continue;
        }
        $file_path = $recipe_folder . '/' . $file;
        if(!unlink($file_path)){
            throw new RuntimeException("Could not delete image.");
        }
    }
    //Delete folder
    if(!rmdir($recipe_folder)){
        throw new RuntimeException("Could not delete recipe folder.");
    }
}

$recipe = getRecipe($conn, $recipe_id);

if(!$recipe){
    http_response_code(404);
    exit("Recipe not found.");
}

$current_image = $recipe["main_image"];

try{
    deleteRecipe($conn, $recipe_id);
    deleteRecipeImages($current_image);
    resetAutoIncrement($conn);
} catch (Throwable $e){
    echo htmlspecialchars($e->getMessage());
    exit;
}

header("Location: admin.php", true, 303);
exit;
