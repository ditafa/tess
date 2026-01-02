<?php
// koneksi database
$conn = new mysqli("localhost", "root", "", "pokemon_db");
if ($conn->connect_error) {
    die("Koneksi database gagal");
}

// buat folder images jika belum ada
if (!is_dir("images")) {
    mkdir("images");
}

// loop pokemon id 1 - 400
for ($id = 1; $id <= 400; $id++) {

    $url = "https://pokeapi.co/api/v2/pokemon/$id";
    $json = file_get_contents($url);
    if (!$json) continue;

    $data = json_decode($json, true);

    // filter weight >= 100
    if ($data['weight'] < 100) continue;

    // simpan gambar pokemon
    $imageUrl = $data['sprites']['front_default'];
    $imagePath = "images/{$id}.png";
    file_put_contents($imagePath, file_get_contents($imageUrl));

    // simpan data pokemon
    $stmt = $conn->prepare(
        "INSERT IGNORE INTO pokemons 
        (id, name, base_experience, weight, image_path)
        VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "isiis",
        $data['id'],
        $data['name'],
        $data['base_experience'],
        $data['weight'],
        $imagePath
    );
    $stmt->execute();

    // simpan abilities (is_hidden = false)
    foreach ($data['abilities'] as $ab) {
        if ($ab['is_hidden']) continue;

        $abilityName = $ab['ability']['name'];

        $conn->query(
            "INSERT IGNORE INTO abilities (name) VALUES ('$abilityName')"
        );

        $result = $conn->query(
            "SELECT id FROM abilities WHERE name='$abilityName'"
        );
        $abilityId = $result->fetch_assoc()['id'];

        $conn->query(
            "INSERT IGNORE INTO pokemon_abilities 
            (pokemon_id, ability_id) 
            VALUES ($id, $abilityId)"
        );
    }
}

echo "Selesai fetch data Pokemon";
