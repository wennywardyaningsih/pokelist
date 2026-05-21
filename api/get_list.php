<?php
    require_once '../env.php';
    $urls = 'https://pokeapi.co/api/v2/pokemon/'; 

    for($i=1;$i<=400;$i++) {
        $url = $urls . $i;
        $fetched = file_get_contents($url);
        $list = json_decode($fetched,true);

        if($list['weight'] >= 100) {
            // save image
            $rawImage = file_get_contents($list['sprites']['front_default']);
            if($rawImage)
            {
                $headers = get_headers($list['sprites']['front_default'], 1);
                $contentType = $headers['Content-Type'];
                $extension = explode('/', $contentType)[1];

                $image_path = $list['name'] . '.' . $extension;
                file_put_contents("../assets/images/". $image_path, $rawImage);
                echo 'Image Saved';
            } else
            {
                echo 'Error Occured';
            }

            $conn = new mysqli(
                $config_database['host'], 
                $config_database['username'], 
                $config_database['password'], 
                $config_database['database']
            );

            if ($conn->connect_error) {
                die("Connection failed: " . $conn->connect_error);
            }

            $is_exist = 0;
            $sql = "SELECT * FROM pokemons WHERE id = " . $i;
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                $is_exist = 1;
            }

            if(!$is_exist) {
                $sql = 'INSERT INTO pokemons (id, name, base_experience, weight, image_path) VALUES(' . $i . ', "' . $list["name"] . '", ' . $list["base_experience"] . ', ' . $list["weight"] . ', "assets/images/' . $image_path . '")';

                if ($conn->query($sql) === TRUE) {
                    // save abilities
                    foreach($list['abilities'] as $ability) {
                        if(!$ability['is_hidden']) {
                            $is_exist = 0;
                            $sql = "SELECT * FROM abilities WHERE name = " . $ability['name'];
                            $result = $conn->query($sql);

                            if ($result->num_rows > 0) {
                                $is_exist = 1;
                                $result = $result->fetch_assoc();
                            }

                            if(!$is_exist) {
                                $sql = 'INSERT INTO abilities (name) VALUES("' . $ability['name'] . '")';

                                if ($conn->query($sql) === TRUE) {
                                    echo "New record created successfully";
                                } else {
                                    echo "Error: " . $sql . "<br>" . $conn->error;
                                }
                                $abilities_id = $conn->insert_id;
                            } else {
                                $abilities_id = $result->id;
                            }

                            // insert into pokemon abilities
                            $sql = 'INSERT INTO pokemon_abilities (pokemon_id, abilities_id) VALUES(' . $i . ', ' . $abilities_id . ')';

                            if ($conn->query($sql) === TRUE) {
                            } else {
                                echo "Error: " . $sql . "<br>" . $conn->error;
                            }
                        }
                    }
                } else {
                    echo "Error: " . $sql . "<br>" . $conn->error;
                }

            }

            $conn->close();
            // echo "<pre>";
            // print_r($list);
            // exit;

        }
    }

?>