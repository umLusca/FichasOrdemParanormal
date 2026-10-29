<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_startup_errors', true);
ini_set('display_errors', true);
$app = true;
require_once "./../config/includes.php";
$con = con();

$_DATA = $_POST ?: [];
if (!empty(file_get_contents('php://input'))) {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!empty($body)) {
        $_DATA += $body;
    }
}
$_QUERY = $_DATA["query"];

$return = array("success" => false, "msg" => "", "error" => "000");
/*
 * 000 = Not found
 * 001 = No permission
 * 002 = Invalid input
 * 003 = Failed
 * 004 = session closed


$_QUERY = match ($_QUERY) {
	"account_user_get" => "checksession" || "get_account" || "check_session" || "account_check" || "login" || "account_login" || "conta_login",
	"account_user_create" => "create_account" || "account_create" || "conta_cadastro",
	"account_user_update" =>  "conta_update",
	"account_user_logout" => "deslogar",
	"account_marca_update" => "set_marca" || "conta_update_marca",
	"account_recovery_set" => "recovery_account" || "account_recovery" || "conta_recuperar",
	"ficha_info_get" => "get_ficha",
	"ficha_all_get" => "get_fichas",
	"ficha_info_update" => "update_ficha",
	"etc_roll" => "roll",
	"ficha_info_create" => "create_ficha",
};
*/
function isMobile(): bool
{
    return (preg_match('/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows (ce|phone)|xda|xiino/i', $useragent) || preg_match('/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i', substr($useragent, 0, 4)));
}

function checksession(string $token): bool|int
{
    $con = con();
    $token = cleanstring($token);
    if (empty($token)) {
        return false;
    }

    $e = explode(':', $token);
    $string = $e[0];
    $Secret = $e[1];


    $a = $con->prepare("SELECT id, selector, hashed_validator, user_id, expiry FROM user_tokens WHERE selector = ? AND expiry >= now() LIMIT 1;");
    $a->bind_param("s", $string);
    $a->execute();
    $tokens = mysqli_fetch_assoc($a->get_result());

    if ($token && password_verify($Secret, $tokens['hashed_validator'])) {
        $a = $con->prepare('SELECT usuarios.id, usuarios.login FROM usuarios INNER JOIN user_tokens ON user_id = usuarios.id WHERE selector = ? AND expiry > now() LIMIT 1');
        $a->bind_param("s", $string);
        $a->execute();
        $ra = $a->get_result();
        if ($ra->num_rows) {
            $user = mysqli_fetch_assoc($ra);
            return (int)$user['id'];
        }
    }
    return false;

}

function autoPrepare(array $array, array $excludes = null, array|string $includes = null, mysqli $con = null): array
{
    $values = [];
    $query = "";

    if (isset($includes, $con) && is_string($includes)) {
        $_d = $con->query("SHOW COLUMNS FROM {$includes} ;");
        $includes = [];
        foreach ($_d as $f) {
            $includes[] = $f["Field"];
        }
    }
    foreach ($array as $item => $valor) {
        $i++;
        if (isset($excludes) && is_array($excludes) && in_array($item, $excludes, true)) {
            $continue = true;
        }
        if (isset($includes) && is_array($includes) && !in_array($item, $includes, true)) {
            $continue = true;
        }
        if ($i === count($array) && $continue) {
            $query = substr($query, 0, -2);
            $continue = false;
            continue;
        }
        if ($continue) {
            $continue = false;
            continue;
        }
        $query .= "$item = ?";

        if ($i < count($array)) {
            $query .= ", ";
        }

        $values[] = $valor;
    }
    return array(
        "query" => $query,
        "values" => $values
    );
}


if (empty($_QUERY)) {
    goto notFound;
}
if ($_QUERY === "account_recovery") {
    $_QUERY = "account_recovery_set";
}
[$category, $subcategory, $action] = explode("_", $_QUERY);

$session_id = cleanstring($_DATA["sessid"] ?: "");
if (!empty($category)) {
    switch ($category) {
        default:
            goto notFound;
        case "account":
            switch ($subcategory) {
                default:
                    goto notFound;
                case "user";
                    switch ($action) {
                        default:
                            goto notFound;
                        case "create":
                            if (!empty($_DATA["nome"])) { // ok
                                $nome = cleanstring($_DATA["nome"], 50);

                                if (!empty($_DATA["login"])) {
                                    $login = cleanstring($_DATA["login"]);

                                    if (!empty($_DATA["email"])) {
                                        $email = cleanstring($_DATA["email"]);

                                        if (!empty($_DATA["senha"] || $_DATA["csenha"])) {
                                            $senha = cleanstring($_DATA["senha"]);

                                            if (Check_Name($nome)) {
                                                if (Check_Login($login) && strlen($login) < 16) {
                                                    if (Check_Email($email)) {
                                                        if (Check_Pass($_DATA["senha"], $_DATA["csenha"])) {
                                                            $a = $con->prepare("SELECT * FROM `usuarios` WHERE `login` = ? or email = ?");
                                                            $a->bind_param("ss", $login, $email);
                                                            $a->execute();
                                                            $a = $a->get_result();
                                                            if (!$a->num_rows) {
                                                                $q = $con->prepare("INSERT INTO `usuarios`(`nome`,`login`,`senha`,`email`,`token`) VALUES (?,?,?,?,uuid());");
                                                                $hash = PassCheck($senha);
                                                                $q->bind_param("ssss", $nome, $login, $hash, $email);
                                                                $q->execute();
                                                                $id = $q->insert_id;
                                                                if ($con->affected_rows > 0) {
                                                                    $f = $con->prepare("SELECT * FROM usuarios WHERE id = ?");
                                                                    $f->execute([$id]);

                                                                    $f = mysqli_fetch_assoc($f->get_result());
                                                                    logar($f["id"]);
                                                                    $return["success"] = true;
                                                                    $return["msg"] = "Conta criada!";

                                                                    $token = remember_me($f["id"], 7, generateRandomString(3));
                                                                    $conta["nome"] = $f["nome"];
                                                                    $conta["email"] = $f["email"];
                                                                    $conta["login"] = $f["login"];
                                                                    $conta["token"] = $token;

                                                                } else {
                                                                    $return["success"] = false;
                                                                    $return["msg"] = "Falha ao criar conta!";
                                                                }
                                                            } else {
                                                                $a = mysqli_fetch_assoc($a);
                                                                if ((int)$a["status"]) {
                                                                    $return["success"] = false;
                                                                    $return["msg"] = "Email/User já cadastrado.";
                                                                    if ($a["email"] === $email) {
                                                                        $return["msg"] = "Email já cadastrado.";

                                                                    }
                                                                    if ($a["login"] === $login) {
                                                                        $return["msg"] = "User já cadastrado.";

                                                                    }
                                                                } else {
                                                                    $q = $con->prepare("UPDATE `usuarios` SET `nome` = ? ,`login` = ?,`senha` = ? , `status` = 1 WHERE `email` = ? ");
                                                                    $q->bind_param("ssss", $nome, $login, $senha, $email);
                                                                    $q->execute();
                                                                    if ($q->affected_rows) {
                                                                        logar($login);
                                                                        $token = remember_me($a["id"], 7, isMobile() ? "APP" : "WEB");

                                                                        $conta["nome"] = $a["nome"];
                                                                        $conta["email"] = $a["email"];
                                                                        $conta["login"] = $a["login"];
                                                                        $conta["token"] = $token;

                                                                        $return["success"] = true;
                                                                        $return["msg"] = "Conta criada!";
                                                                    } else {
                                                                        $return["success"] = false;
                                                                        $return["msg"] = "Falha ao criar conta!";
                                                                    }
                                                                }
                                                            }
                                                        } else {
                                                            $er = Check_Pass($_DATA["senha"], $_DATA["csenha"], true);
                                                            $return["success"] = false;
                                                            $return["msg"] = $er["msg"];
                                                        }
                                                    } else {
                                                        $return["msg"] = "Email inválido.";
                                                        $return["success"] = false;
                                                    }
                                                } else {
                                                    $return["success"] = false;
                                                    $return["msg"] = "Seu username só pode ter letras, números e \"_\"";
                                                }
                                            } else {
                                                $return["msg"] = "Seu nome só pode ter letras e espaços.";
                                                $return["success"] = false;
                                            }
                                        } else {
                                            $return["success"] = false;
                                            $return["msg"] = "Insira uma senha.";
                                        }
                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = "Insira um email.";
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = "Insira um username.";
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Insira um nome.";
                            }
                            break;
                        case "get":
                            if (!empty($session_id)) {
                                if (checksession($session_id)) {
                                    $user = checksession($session_id);
                                    $q = $con->prepare("SELECT * FROM `usuarios` WHERE `id`  = ?;");
                                    $q->bind_param("i", $user);
                                    $q->execute();

                                    $q = $q->get_result();
                                    if ($q->num_rows) {
                                        $tv = mysqli_fetch_array($q);
                                        $return["success"] = true;
                                        $conta["nome"] = $tv["nome"];
                                        $conta["email"] = $tv["email"];
                                        $conta["login"] = $tv["login"];
                                        $conta["marca"] = $tv["marca"];
                                        $return["conta"] = $conta;
                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = 'Essa conta não existe.';
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = 'Sua conta já foi encerrada.';
                                }
                            } else if (!empty($_DATA["login"])) {
                                $login = cleanstring($_DATA["login"]);
                                if (!empty($_DATA["senha"])) {
                                    $senha = cleanstring($_DATA["senha"]);
                                    $qu = $con->prepare("SELECT * FROM `usuarios` WHERE (usuarios.login = ?) OR (usuarios.email = ?);");
                                    $qu->bind_param("ss", $login, $login);
                                    $qu->execute();
                                    $qu = $qu->get_result();
                                    if ($qu->num_rows) {
                                        $rq = mysqli_fetch_assoc($qu);
                                        if (cryptthis($senha) === $rq["senha"] || PassCheck($senha, $rq["senha"])) {
                                            logar($rq["id"]);
                                            $token = remember_me($rq["id"], 7, generateRandomString(3));
                                            $return["success"] = true;
                                            $return["msg"] = "Sucesso ao fazer login!";

                                            $conta["nome"] = $rq["nome"];
                                            $conta["email"] = $rq["email"];
                                            $conta["login"] = $rq["login"];
                                            $conta["marca"] = $rq["marca"];
                                            $return["conta"] = $conta;

                                            $return["conta"]["token"] = $token;
                                            if (cryptthis($senha) === $rq["senha"]) {
                                                $f = $con->prepare("UPDATE usuarios SET senha = ? WHERE usuarios.login = ?");
                                                $nsenha = PassCheck($senha);
                                                $f->bind_param("ss", $nsenha, $login);
                                                $f->execute();

                                            }
                                        } else {
                                            $return["success"] = false;
                                            if (Check_Email($login)) {
                                                $return["msg"] = "Email e/ou senha incorretos.";
                                            } else {
                                                $return["msg"] = "Username e/ou senha incorretos.";
                                            }
                                        }
                                    } else {
                                        $return["success"] = false;
                                        if (Check_Email($login)) {
                                            $return["msg"] = "Email e/ou senha incorretos.";
                                        } else {
                                            $return["msg"] = "Username e/ou senha incorretos.";
                                        }
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = "Preencha sua senha.";
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Preencha seu username/email.";
                            }
                            break;
                        case "update":
                            if (checksession($session_id)) {
                                if (isset($_DATA["asenha"]) && !empty($_DATA["asenha"])) {
                                    $senha = cleanstring($_DATA["asenha"]);
                                    $user = checksession($session_id);

                                    $u = $con->prepare("SELECT * FROM usuarios WHERE id = ?");
                                    $u->bind_param("i", $user);
                                    $u->execute();
                                    $u = mysqli_fetch_assoc($u->get_result());
                                    if ($u["senha"] === cryptthis($senha) || PassCheck($senha, $u["senha"])) {
                                        if (!PassCheck($senha, $u["senha"])) {
                                            $_a = $con->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
                                            $nn = PassCheck($senha);
                                            $_a->bind_param("si", $nn, $user);
                                            $_a->execute();
                                        } //Atualiza para nova criptografia

                                        if (isset($_DATA["nsenha"], $_DATA["csenha"]) && !empty($_DATA["nsenha"]) && !empty($_DATA["csenha"])) {
                                            $nsenha = cleanstring($_DATA["nsenha"]);
                                            $csenha = cleanstring($_DATA["csenha"]);

                                            if (Check_Pass($nsenha, $csenha)) {
                                                $a = $con->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
                                                $nsenha = PassCheck($nsenha);
                                                $a->bind_param("si", $nsenha, $user);
                                                $a->execute();
                                                if ($con->affected_rows) {
                                                    $return["success"] = true;
                                                    $return["msg"] .= "Sua senha foi atualizada.";
                                                } else {
                                                    $return["success"] = false;
                                                    $return["msg"] = "Erro no banco de dados.";
                                                }
                                            } else {
                                                $return["success"] = false;
                                                $return["msg"] = Check_Pass($nsenha, $csenha, 1)["msg"];
                                            }
                                        } else if ((isset($_DATA["nsenha"]) && !empty($_DATA["nsenha"])) || (isset($_DATA["csenha"]) && !empty($_DATA["csenha"]))) {
                                            $return["success"] = false;
                                            $return["msg"] = "Preencha os campo das senhas.";
                                        }

                                        if (isset($_DATA["email"]) && !empty($_DATA["email"])) {
                                            $email = cleanstring($_DATA["email"]);
                                            if (Check_Email($email)) {
                                                $a = $con->prepare("SELECT * FROM usuarios WHERE email = ? ;");
                                                $a->bind_param("s", $email);
                                                $a->execute();
                                                $a = $a->get_result();
                                                if ($a->num_rows) {
                                                    $ra = mysqli_fetch_array($a);

                                                    if (!$ra["status"]) {
                                                        $con->query("DELETE FROM usuarios WHERE id = {$ra["id"]};");
                                                        $b = $con->prepare("UPDATE usuarios SET email = ? WHERE id = ? ;");
                                                        $b->bind_param("si", $email, $user);
                                                        $b->execute();
                                                        if ($con->affected_rows) {
                                                            $_SESSION["UserEmail"] = $email;
                                                            $return["success"] = true;
                                                            $return["msg"] = "Email atualizado.";
                                                        } else {
                                                            $return["success"] = false;
                                                            $return["msg"] = "Erro no banco de dados.";
                                                        }
                                                    } else {
                                                        $return["success"] = false;
                                                        $return["msg"] = "Email já em uso.";
                                                    }
                                                } else {
                                                    $c = $con->prepare("UPDATE usuarios SET email = ? WHERE id = ?");
                                                    $c->bind_param("si", $email, $user);
                                                    $c->execute();
                                                    if ($con->affected_rows) {
                                                        $_SESSION["UserEmail"] = $email;
                                                        $return["success"] = true;
                                                        $return["msg"] = "Email Atualizado.";
                                                    } else {
                                                        $return["success"] = false;
                                                        $return["msg"] = "Erro no banco de dados.";
                                                    }
                                                }
                                            } else {
                                                $return["success"] = false;
                                                $return["msg"] = "Este email não é válido";
                                            }
                                        }
                                        if (isset($_DATA["username"]) && !empty($_DATA["username"])) {
                                            $username = cleanstring($_DATA["username"]);
                                            if (Check_Login($username)) {
                                                $a = $con->prepare("SELECT * FROM usuarios WHERE login = ? ;");
                                                $a->bind_param("s", $username);
                                                $a->execute();
                                                $a = $a->get_result();
                                                if (!$a->num_rows) {
                                                    $b = $con->prepare("UPDATE usuarios SET login = ? WHERE id = ? ;");
                                                    $b->bind_param("si", $username, $user);
                                                    $b->execute();
                                                    if ($con->affected_rows) {
                                                        $_SESSION["UserLogin"] = $username;
                                                        $return["success"] = true;
                                                        $return["msg"] .= "Alterado Username;";
                                                    } else {
                                                        $return["success"] = false;
                                                        $return["msg"] .= "Falha ao alterar username, erro na database;";
                                                    }
                                                } else {
                                                    $return["success"] = false;
                                                    $return["msg"] .= "Este username ja está em uso;";
                                                }
                                            } else {
                                                $return["success"] = false;
                                                $return["msg"] .= "Este username não é válido;";
                                            }
                                        }
                                        if (isset($_DATA["nome"]) && !empty($_DATA["nome"])) {
                                            $nome = cleanstring($_DATA["nome"]);
                                            if (Check_Name($nome)) {
                                                $b = $con->prepare("UPDATE usuarios SET nome = ? WHERE id = ? ;");
                                                $b->bind_param("si", $nome, $user);
                                                $b->execute();
                                                if ($con->affected_rows) {
                                                    $_SESSION["UserName"] = $nome;
                                                    $return["success"] = true;
                                                    $return["msg"] .= "Alterado Nome;";
                                                } else {
                                                    $return["success"] = false;
                                                    $return["msg"] .= "Falha ao alterar nome, erro na database;";
                                                }
                                            } else {
                                                $return["success"] = false;
                                                $return["msg"] .= "Este Nome não é válido;";
                                            }
                                        }


                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = "Sua senha atual está incorreta.";
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = "Preencha sua senha.";
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Sua sessão encerrou.";
                            }
                            break;
                        case "marca":
                            $userid = checksession($session_id);
                            if ($userid) {
                                if (!empty($_DATA["marca"])) {
                                    $marca = cleanstring($_DATA["marca"], 255);
                                    $q = $con->query("SELECT * FROM `usuarios` WHERE `id` = '" . $_SESSION["UserID"] . "';");
                                    $rq = mysqli_fetch_array($q);
                                    if ($marca != $rq["marca"]) {
                                        $a = $con->prepare("UPDATE `usuarios` SET `marca` = ? WHERE `id` = ? ;");
                                        $a->bind_param("si", $marca, $userid);
                                        $a->execute();
                                        $return["success"] = (bool)$con->affected_rows;
                                        if ($return["success"]) {
                                            $_SESSION["UserMarca"] = cleanstring($_POST["urlmarca"]);
                                            $return["marca"] = $marca;
                                            $return["success"] = true;
                                            $return["msg"] = "Marca alterada com Sucesso";
                                        } else {
                                            $return["success"] = true;
                                            $return["msg"] = "Não atualizado";
                                        }
                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = "Sua marca é igual a anterior, nada alterado.";
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = "O link não é válido...";
                                }

                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Sua sessão encerrou.";
                            }
                            break;
                        case "logout":
                            $user = checksession($session_id);
                            $a = $con->prepare("DELETE FROM user_tokens WHERE user_id = ? ;");
                            $a->bind_param("i", $user);
                            $a->execute();
                            break;
                    }
                    break;
                case "recovery":
                    switch ($action) {
                        default:
                            goto notFound;
                        case "set":
                            if (!empty($_DATA["email"])) {
                                $email = cleanstring($_DATA["email"]);
                                if (Check_Email($email)) {
                                    $s = $con->query("SELECT * FROM `usuarios` WHERE `email` = '" . $email . "'");
                                    if ($s->num_rows > 0) {
                                        $ds = mysqli_fetch_array($s);

                                        $hash = md5(md5($email) . md5($ds["nome"]) . strtotime(date('m/d/Y h:i:s')));

                                        $k = $con->prepare("INSERT INTO `recuperar_senha` (`id_usuario`,`hash`,`email`,`data`) VALUES ( ? , ? , ? ,NOW())");

                                        if ($k->execute([$ds["id"], $hash, $email])) {
                                            $link = "https://fichasop.com/conta/recuperar?recovery=" . $hash;

                                            $emailmsg = emailContent("recuperar", $link);
                                            if (Send_Email('Recuperar Conta', $email, $emailmsg)) {
                                                $return["success"] = true;
                                                $return["msg"] = 'Email enviado! Verifique sua caixa de email.';
                                            } else {
                                                $return["success"] = false;
                                                $return["msg"] = "Falha ao enviar! contate um administrador.";
                                            }
                                        } else {
                                            $return["success"] = false;
                                            $return["msg"] = "Falha interna no servidor.";
                                        }
                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = 'Email não cadastrado.';
                                    }

                                } else {
                                    $return["msg"] = "Email não é válido.";
                                    $return["success"] = false;
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Preencha seu email.";
                            }
                            break;
                    }
                    break;
                case "marca":
                    break;
            }
            break;
        case "fichas":
            switch ($subcategory) {
                default:
                    goto notFound;
                case "all":
                    switch ($action) {
                        default:
                            goto notFound;
                        case "create":

                            $msg = [];
                            $sucesso = true;
                            $iduser = checksession($session_id);
                            if ($iduser) {
                                $convite = cleanstring($_DATA["convite"]);

                                if (!empty($_DATA["nome"])) {
                                    $nome = cleanstring($_DATA["nome"]);
                                    if (preg_match('/^[a-zA-Z áéíóúãõàèìòùÁÉÍÓÚÃÕÀÈÌÒÙçÇ"]*$/', $nome)) {

                                        $fotos = cleanstring($_DATA["fotourl"] ?: "https://fichasop.com/assets/img/Man.webp");
                                        $origem = cleanstring($_DATA["origem"], 50);
                                        $classe = cleanstring($_DATA["classe"], 50);
                                        $trilha = cleanstring($_DATA["trilha"], 50);
                                        $nex = minmax($_DATA["nex"], 0, 100);
                                        $idade = minmax($_DATA["idade"], 0, 150);
                                        $forca = minmax($_DATA["forca"], -25, 25);
                                        $agilidade = minmax($_DATA["agilidade"], -25, 25);
                                        $intelecto = minmax($_DATA["intelecto"], -25, 25);
                                        $presenca = minmax($_DATA["presenca"], -25, 25);
                                        $vigor = minmax($_DATA["vigor"], -25, 25);


                                        $pv = minmax($_DATA["pv"], 1, 999999);
                                        $san = minmax($_DATA["san"], 1, 999999);
                                        $pe = minmax($_DATA["pe"], 1, 999999);

                                        $bpv = minmax($_DATA["bpv"], 1, 999999);
                                        $bsan = minmax($_DATA["bsan"], 1, 999999);
                                        $bpe = minmax($_DATA["bpe"], 1, 999999);

                                        $spv = minmax($_DATA["somapv"], 1, 999999);
                                        $ssan = minmax($_DATA["somasan"], 1, 999999);
                                        $spe = minmax($_DATA["somape"], 1, 999999);

                                        $ppv = minmax($_DATA["skippedpv"], 0, 20);
                                        $psan = minmax($_DATA["skippedsan"], 0, 20);
                                        $ppe = minmax($_DATA["skippedpe"], 0, 20);


                                        $patente = cleanstring($_DATA["patente"], 50);
                                        $local = cleanstring($_DATA["local"] ?: '');
                                        $historia = cleanstring($_DATA["historia"] ?: '');

                                        if ($pv == 1) {
                                            $pv = calcularvida($nex, $classe, $vigor, $trilha, $origem);
                                        }
                                        if ($san == 1) {
                                            $san = calcularsan($nex, $classe, $trilha, $origem);
                                        }

                                        if ($pe == 1) {
                                            $pe = calcularpe($nex, $classe, $presenca, $trilha, $origem);
                                        }

                                        $sangue = minmax($_DATA["sangue"]);
                                        $morte = minmax($_DATA["morte"]);
                                        $conhecimento = minmax($_DATA["conhecimento"]);
                                        $energia = minmax($_DATA["energia"]);
                                        $sanidade = minmax($_DATA["sanidade"]);
                                        $fisico = minmax($_DATA["fisico"]);
                                        $balistico = minmax($_DATA["balistico"]);

                                        $acrobacia = minmax($_DATA["acrobacia"]);
                                        $adestramento = minmax($_DATA["adestramento"]);
                                        $artes = minmax($_DATA["artes"]);
                                        $atletismo = minmax($_DATA["atletismo"]);
                                        $atualidades = minmax($_DATA["atualidades"]);
                                        $ciencia = minmax($_DATA["ciencia"]);
                                        $crime = minmax($_DATA["crime"]);
                                        $diplomacia = minmax($_DATA["diplomacia"]);
                                        $enganacao = minmax($_DATA["enganacao"]);
                                        $fortitude = minmax($_DATA["fortitude"]);
                                        $furtividade = minmax($_DATA["furtividade"]);
                                        $intimidacao = minmax($_DATA["intimidacao"]);
                                        $intuicao = minmax($_DATA["intuicao"]);
                                        $investigacao = minmax($_DATA["investigacao"]);
                                        $iniciativa = minmax($_DATA["iniciativa"]);
                                        $luta = minmax($_DATA["luta"]);
                                        $medicina = minmax($_DATA["medicina"]);
                                        $ocultismo = minmax($_DATA["ocultismo"]);
                                        $percepcao = minmax($_DATA["percepcao"]);
                                        $pilotagem = minmax($_DATA["pilotagem"]);
                                        $pontaria = minmax($_DATA["pontaria"]);
                                        $profissao = minmax($_DATA["profissao"]);
                                        $reflexo = minmax($_DATA["reflexo"]);
                                        $religiao = minmax($_DATA["religiao"]);
                                        $sobrevivencia = minmax($_DATA["sobrevivencia"]);
                                        $tatica = minmax($_DATA["tatica"]);
                                        $tecnologia = minmax($_DATA["tecnologia"]);
                                        $vontade = minmax($_DATA["vontade"]);
                                        $passiva = minmax($_DATA["passiva"]);
                                        $bloqueio = minmax($_DATA["bloqueio"]);
                                        $esquiva = minmax($_DATA["esquiva"]);


                                        switch ($origem) {
                                            default:
                                                break;
                                            case "Acadêmico": //Academico
                                                $habnam = "Saber é Poder (Origem)";
                                                $habdes = "Quando faz um teste usando Intelecto, você pode gastar 2 PE para receber +5 nesse teste.";
                                                $ciencia = $investigacao = 5;
                                                break;
                                            case "Agente de Saúde": // Agente de Sáudeo
                                                $habnam = "Técnicas Medicinais (Origem)";
                                                $habdes = "Sempre que você cura um personagem, você adiciona seu Intelecto no total de PV curados.";
                                                $intuicao = $medicina = 5;
                                                break;
                                            case "Amnésico":// Amnésico
                                                $habnam = 'Vislumbres do Passado. (Origem)';
                                                $habdes = ' Uma vez por missão, você pode fazer um teste de Intelecto (DT 10) para reconhecer pessoas ou lugares familiares, que tenha encontrado antes de perder a memória. Se passar, recebe 1d4 PE temporários e, a critério do mestre, uma informação útil.';
                                                break;
                                            case "Artista": // Artista
                                                $habnam = "Magnum Opus (Origem)";
                                                $habdes = "Você é famoso por uma de suas obras. Uma vez por missão, pode determinar que um personagem envolvido em uma cena de Interação o reconheça. Você recebe +5 em testes de Diplomacia, Enganação, Intuição e Intimidação contra aquele personagem. A critério do mestre, pode receber esses bônus em outras situações nas quais seria reconhecido.";
                                                $artes = $enganacao = 5;
                                                break;
                                            case "Atleta": // Atleta
                                                $habnam = "110% (Origem)";
                                                $habdes = "Quando faz um teste de perícia usando Força ou Agilidade (exceto Luta e Pontaria) você pode gastar 2 PE para receber +5 nesse teste.";
                                                $atletismo = $acrobacia = 5;
                                                break;
                                            case "Chef": // Chef
                                                $habnam = "Ingrediente Secreto (Origem)";
                                                $habdes = "Em cenas de interlúdio, você pode gastar uma ação para cozinhar um prato gostoso. Cada membro do grupo (incluindo você) que gastar uma ação para se alimentar recebe o benefício de dois pratos (caso o mesmo benefício seja escolhido duas vezes, seus efeitos se acumulam).";
                                                $fortitude = $profissao = 5;
                                                break;
                                            case "Criminoso": // criminalidades
                                                $habnam = "O Crime Compensa (Origem)";
                                                $habdes = "No final de uma missão, escolha um item encontrado na missão. Em sua próxima missão, você pode incluir esse item em seu inventário sem que ele conte em seu limite de itens por patente.";
                                                $crime = $furtividade = 5;
                                                break;
                                            case "Cultista Arrependido": // Cultista Arrependido
                                                $habnam = "Traços do Outro Lado. (Origem)";
                                                $habdes = "Você possui um poder paranormal à sua escolha. Porém, começa o jogo com metade da Sanidade normal para sua classe.";
                                                $religiao = $ocultismo = 5;
                                                break;
                                            case "Desgarrado": // Desgarradp
                                                $habnam = "Calejado. (Origem)";
                                                $habdes = "Você recebe +1 PV para cada 5% de NEX. (Adicionado Automáticamente!)";
                                                $fortitude = $sobrevivencia = 5;
                                                break;
                                            case "Engenheiro": // Engenheiro
                                                $habnam = "Ferramentas Favoritas. (Origem)";
                                                $habdes = "Um item a sua escolha (exceto armas) conta como uma categoria abaixo (por exemplo, um item de categoria II conta como categoria I para você).";
                                                $profissao = $tecnologia = 5;
                                                break;
                                            case "Executivo": //Executivo
                                                $habnam = "Processo Otimizado. (Origem)";
                                                $habdes = "Sempre que faz um teste de perícia durante um teste estendido, pode pagar 2 PE para receber +5 nesse teste.";
                                                $diplomacia = $profissao = 5;
                                                break;
                                            case "Investigador": //Inbestigador
                                                $habnam = "Faro para Pistas. (Origem)";
                                                $habdes = "Uma vez por cena, quando fizer um teste para procurar pistas, você pode gastar 1 PE para receber +5 nesse teste.";
                                                $investigacao = $percepcao = 5;
                                                break;
                                            case "Lutador": // Lutador
                                                $habnam = "Mão Pesada. (Origem)";
                                                $habdes = "Você recebe +2 em rolagens de dano com ataques corpo a corpo.";
                                                $luta = $reflexo = 5;
                                                break;
                                            case "Magnata": // Magnata
                                                $habnam = "Patrocinador da Ordem. (Origem)";
                                                $habdes = "Seu limite de crédito é sempre considerado um acima do atual.";
                                                $diplomacia = $pilotagem = 5;
                                                break;
                                            case "Mercenário": // Mercenário
                                                $habnam = "Posição de Combate (Origem)";
                                                $habdes = " No primeiro turno de cada cena de ação, você pode gastar 2 PE para receber uma ação de movimento adicional.";
                                                $iniciativa = $intimidacao = 5;
                                                break;
                                            case "Militar": // mlitar
                                                $habnam = "Para Bellum. (Origem)";
                                                $habdes = "Você recebe +2 em rolagens de dano com armas de fogo.";
                                                $tatica = $pontaria = 5;
                                                break;
                                            case "Operário": // Operário
                                                $habnam = "Ferramenta de Trabalho. (Origem)";
                                                $habdes = "Escolha uma arma simples ou tática que, a critério do mestre, poderia ser usada como ferramenta em sua profissão (como uma marreta para um pedreiro). Você sabe usar a arma escolhida e recebe +1 em testes de ataque, rolagens de dano e margem de ameaça com ela.";
                                                $fortitude = $profissao = 5;
                                                break;
                                            case "Policial": // Policiaçl
                                                $habnam = "Patrulha (Origem)";
                                                $habdes = "Você recebe +2 em Defesa.";
                                                $percepcao = $pontaria = 5;
                                                break;
                                            case "Religioso": // Religioso
                                                $habnam = "Acalentar. (Origem)";
                                                $habdes = "Você recebe +5 em testes de Religião para acalmar. Além disso, quando acalma uma pessoa, ela recebe um número de pontos de Sanidade igual a 1d6 + a sua Presença.";
                                                $religiao = $vontade = 5;
                                                break;
                                            case "Servidor Público": // Servidor Público
                                                $habnam = "Espírito Cívico. (Origem)";
                                                $habdes = "Sempre que faz um teste para ajudar, você pode gastar 1 PE para aumentar o bônus concedido em +2.";
                                                $intuicao = $vontade = 5;
                                                break;
                                            case "Teórico da Conspiração": // Teórico
                                                $habnam = "Eu Já Sabia. (Origem)";
                                                $habdes = "Você não se abala com entidades ou anomalias. Afinal, sempre soube que isso tudo existia. Você recebe resistência a dano mental igual ao seu Intelecto.";
                                                $investigacao = $ocultismo = 5;
                                                break;
                                            case "TI": // ti
                                                $habnam = "Motor de Busca (Origem)";
                                                $habdes = "A critério do Mestre, sempre que tiver acesso a internet, você pode gastar 2 PE para substituir um teste de perícia qualquer por um teste de Tecnologia.";
                                                $investigacao = $tecnologia = 5;
                                                break;
                                            case "Trabalhador Rural": // trabaiador
                                                $habnam = "Desbravador. (Origem)";
                                                $habdes = "Quando faz um teste de Adestramento ou Sobrevivência, você pode gastar 2 PE para receber +5 nesse teste. Além disso, você não sofre penalidade em deslocamento por terreno dif ícil.";
                                                $adestramento = $sobrevivencia = 5;
                                                break;
                                            case "Trambiqueiro": // rambiqueiro
                                                $habnam = "Impostor. (Origem)";
                                                $habdes = "Uma vez por cena, você pode gastar 2 PE para substituir um teste de perícia qualquer por um teste de Enganação.";
                                                $crime = $enganacao = 5;
                                                break;
                                            case "Universitário": // Universitário
                                                $habnam = "Dedicação. (Origem)";
                                                $habdes = "ocê recebe +1 PE, e mais 1 PE adicional a cada NEX ímpar (15%, 25%...). Além disso, seu limite de PE por turno aumenta em 1 (em NEX 5% seu limite é 2, em NEX 10% é 3 e assim por diante).";
                                                $investigacao = $atualidades = 5;
                                                break;
                                            case "Vítima": // Vítima
                                                $habnam = "Cicatrizes Psicológicas. (Origem)";
                                                $habdes = "Você recebe +1 de Sanidade para cada 5% de NEX (Adicionado automaticamente.)";
                                                $reflexo = $vontade = 5;
                                                break;
                                        }
                                        switch ($classe) {
                                            default:
                                                break;
                                            case "Mundano": //Combatente
                                                $hcn = "Empenho (Classe)";
                                                $hcd = "Você pode não ter treinamento especial, mas compensa com dedicação e esforço. Quando faz um teste de perícia, você pode gastar 1 PE para receber +2 nesse teste.";
                                                $pt[0] = "Armas Simples";
                                                break;
                                            case "Combatente": //Combatente
                                                $hcn = "Ataque Especial (Classe)";
                                                $hcd = "Quando faz um ataque, você pode gastar 2 PE para receber +5 no teste de ataque ou na rolagem de dano.";
                                                $pt[0] = "Armas Simples";
                                                $pt[3] = "Armas de táticas";
                                                $pt[4] = "Proteções leves";
                                                break;
                                            case "Especialista":
                                                $hcn = "Perito (Classe)";
                                                $hcd = "Escolha duas perícias nas quais você é treinado (exceto Luta e Pontaria). Quando faz um teste de uma dessas perícias, você pode gastar 2 PE para somar +1d6 no resultado do teste. ";
                                                $hcn2 = "Eclético (Classe)";
                                                $hcd2 = "Quando faz um teste de uma perícia, você pode gastar 2 PE para receber os benefícios de ser treinado nesta perícia.";
                                                $pt[0] = "Armas Simples";
                                                $pt[2] = "Proteções leves";
                                                break;
                                            case "Ocultista":
                                                $hcn = "Escolhido pelo Outro Lado (Classe)";
                                                $hcd = "Você pode lançar rituais de 1º círculo.";
                                                $ocultismo = $vontade = 5;
                                                $pt[0] = "Armas Simples";
                                                break;

                                        }

                                        if ($sucesso) {
                                            $vp = $con->prepare("SELECT * FROM `fichas_personagem` WHERE `usuario` = ? AND `nome` = ?");
                                            $vp->bind_param("is", $iduser, $nome);
                                            $vp->execute();
                                            $rvp = $vp->get_result();
                                            if ($rvp->num_rows == 0) {
                                                $vapo = $con->query("SELECT * FROM `fichas_personagem` WHERE `usuario` = '$iduser' Limit 1;");
                                                $vl = $con->query("SELECT * FROM `ligacoes` WHERE `id_usuario`='$iduser' AND `token` = '" . $convite . "' AND `id_ficha` is null;");
                                                $qp = $con->prepare("INSERT INTO `fichas_personagem` (`id`, `token`, `public`, `usuario`, `nome`, `foto`, `origem`, `classe`, `trilha`, `nex`, `patente`, `idade`, `local`, `historia`, `forca`, `agilidade`, `inteligencia`, `presenca`, `vigor`, `pv`, `pva`, `san`, `sana`, `pe`, `pea`, `morrendo`, `enlouquecendo`, `passiva`, `bloqueio`, `esquiva`, `mental`, `sangue`, `morte`, `energia`, `conhecimento`, `fisica`, `balistica`,`acrobacias`,`adestramento`,`artes`,`atualidades`,`atletismo`,`ciencia`,`crime`,`diplomacia`,`enganacao`,`fortitude`,`furtividade`,`iniciativa`,`intimidacao`,`intuicao`,`investigacao`,`luta`,`medicina`,`ocultismo`,`percepcao`,`pilotagem`,`pontaria`,`profissao`,`reflexos`,`religiao`,`sobrevivencia`,`tatica`,`tecnologia`,`vontade`)
                                                                    VALUES ('', UUID() ,'0', ? , ?, ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , 0 , 0 , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? ,? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? , ? );");
                                                $qp->bind_param("isssssiiissiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiiii", $iduser, $nome, $foto, $origem, $classe, $trilha, $nex, $patente, $idade, $local, $historia, $forca, $agilidade, $intelecto, $presenca, $vigor, $pv, $pv, $san, $san, $pe, $pe, $passiva, $bloqueio, $esquiva, $sanidade, $sangue, $morte, $energia, $conhecimento, $fisico, $balistico, $acrobacia, $adestramento, $artes, $atualidades, $atletismo, $ciencia, $crime, $diplomacia, $enganacao, $fortitude, $furtividade, $iniciativa, $intimidacao, $intuicao, $investigacao, $luta, $medicina, $ocultismo, $percepcao, $pilotagem, $pontaria, $profissao, $reflexo, $religiao, $sobrevivencia, $tatica, $tecnologia, $vontade);
                                                $sucesso = $qp->execute();
                                                $id = mysqli_insert_id($con);
                                                if (!empty($hcn)) {
                                                    $dp = $con->query("INSERT INTO `habilidades`(`id_ficha`,`nome`,`descricao`,`id`) VALUES ('$id','$hcn','$hcd','')");
                                                }
                                                if (!empty($hcn2)) {
                                                    $dp = $con->query("INSERT INTO `habilidades`(`id_ficha`,`nome`,`descricao`,`id`) VALUES ('$id','$hcn2','$hcd2','')");
                                                }
                                                if (!empty($habnam)) {
                                                    $dp = $con->query("INSERT INTO `habilidades`(`id_ficha`,`nome`,`descricao`,`id`) VALUES ('$id','$habnam','$habdes','')");
                                                }
                                                if (isset($pt)) {
                                                    foreach ($pt as $i) {
                                                        if (!empty($i)) {
                                                            $p = $con->query("INSERT INTO `proeficiencias` (`nome`,`id_ficha`) VALUES ('" . $i . "','" . $id . "');");
                                                        }
                                                    }
                                                }
                                                $al = $con->query("UPDATE `ligacoes` SET `id_ficha` = '" . $id . "' WHERE `ligacoes`.`token` = '" . $convite . "' AND `ligacoes`.`id_usuario` = '" . $iduser . "' LIMIT 1;");
                                                $msg = $sucesso ? "Personagem Criado com sucesso!" : "Houve uma falha ao adicionar personagem na database, contate um administrador!";
                                            } else {
                                                $sucesso = false;
                                                $msg = 'Já Existe um Personagem seu com esse mesmo nome!(Provavelmente houve duplicação ao salvar, então só ir para pagina do seu personagem.)';
                                            }
                                        }
                                    } else {
                                        $sucesso = false;
                                        $msg = "Sua sessão expirou, faça login novamente.";
                                    }


                                } else {
                                    $msg = "Apenas Letras e Espaços são permitidos no nome!";
                                    $sucesso = false;
                                }
                            } else {
                                $sucesso = false;
                                $msg = "Preencha o nome do seu personagem!";
                            }
                            $return["id"] = $id;
                            $return["msg"] = $msg;
                            $return["success"] = $sucesso;
                            break;
                        case "get": // ok
                            if (checksession($session_id)) {
                                $user = checksession($session_id);
                                $a = $con->prepare("SELECT fichas_personagem.nome, fichas_personagem.token,public, foto, trilha, classe, origem, nex, local, idade, missoes.nome as missao FROM fichas_personagem left join (ligacoes left join missoes on ligacoes.id_missao = missoes.id) on ligacoes.id_ficha = fichas_personagem.id  where fichas_personagem.usuario = ?;");
                                $a->bind_param("i", $user);
                                $a->execute();
                                $a = $a->get_result();
                                $output = [];
                                foreach ($a as $i => $rf):
                                    $output[] = $rf;
                                endforeach;
                                $return["fichas"] = $output;
                                $return["success"] = true;
                                $return["total"] = $a->num_rows;
                                if (!$a->num_rows) {
                                    $return["success"] = false;
                                    $return["msg"] = "Nenhuma ficha encontrada.";
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Sua sessão encerrou.";
                            }
                            break;
                    }
                    break;

                case "info":
                    switch ($action) {
                        default:
                            goto notFound;

                        case "update":
                            $token = cleanstring($_DATA["token"]);
                            if (checksession($session_id)) {
                                $user = checksession($session_id);
                                if (VerificarPermissaoFicha($token, $user)) {

                                    $a = $con->prepare("SELECT * FROM `fichas_personagem` WHERE `token`= ?");
                                    $a->bind_param("s", $token);
                                    $a->execute();
                                    $a = $a->get_result();
                                    if ($a->num_rows) {# Encontrou a ficha
                                        if (isset($_DATA["dados"]) && !empty($_DATA["dados"] && is_array($_DATA["dados"]))) {

                                            $return["success"] = false;
                                            // rituais|poderes|proficiencias|habilidade|armas
                                            if (isset($_DATA["dados"]["armas"]) && is_array($_DATA["dados"]["armas"])) {
                                                foreach ($_DATA["dados"]["armas"] as $arma) {
                                                    $inv = autoPrepare($arma, ["id", "id_ficha"], "inventario", $con);
                                                    $inv["values"][] = $arma["id"];
                                                    $inv["values"][] = $token;
                                                    $a = $con->prepare("UPDATE inventario SET {$inv["query"]} WHERE id in (SELECT item_id FROM armas WHERE id = ?) and id_ficha in (select id from fichas_personagem where token = ?);");
                                                    $a->execute($inv["values"]);

                                                    $stmt = autoPrepare($arma, ["id", "id_ficha"], "armas", $con);
                                                    $stmt["values"][] = $arma["id"];
                                                    $stmt["values"][] = $token;
                                                    $stmt["query"] = str_replace("foto", "i.foto", $stmt["query"]);
                                                    $r = $con->prepare("UPDATE armas JOIN inventario i ON armas.item_id = i.id SET {$stmt["query"]} WHERE armas.id = ? AND i.id_ficha in (select id from fichas_personagem where token = ?);");
                                                    $r->execute($stmt["values"]);
                                                }
                                                $return["success"] = true;
                                            }

                                            if (isset($_DATA["dados"]["habilidades"]) && is_array($_DATA["dados"]["habilidades"])) {
                                                foreach ($_DATA["dados"]["habilidades"] as $hab) {
                                                    $stmt = autoPrepare($hab, ["id", "id_ficha"], "habilidades", $con);
                                                    $stmt["values"][] = $hab["id"];
                                                    $stmt["values"][] = $token;
                                                    $r = $con->prepare("UPDATE habilidades SET {$stmt["query"]} WHERE id = ? AND id_ficha in (SELECT id from fichas_personagem where token = ?) ");
                                                    $r->execute($stmt["values"]);
                                                }
                                                $return["success"] = true;
                                            }
                                            if (isset($_DATA["dados"]["itens"]) && is_array($_DATA["dados"]["itens"])) {
                                                foreach ($_DATA["dados"]["itens"] as $item) {
                                                    $stmt = autoPrepare($item, ["id", "id_ficha"], "inventario", $con);
                                                    $stmt["values"][] = $item["id"];
                                                    $stmt["values"][] = $token;
                                                    $r = $con->prepare("UPDATE inventario SET {$stmt["query"]} WHERE id = ? AND id_ficha in (SELECT id from fichas_personagem where token = ?) ");
                                                    $r->execute($stmt["values"]);
                                                }
                                                $return["success"] = true;
                                            }
                                            if (isset($_DATA["dados"]["poderes"]) && is_array($_DATA["dados"]["poderes"])) {
                                                foreach ($_DATA["dados"]["poderes"] as $poder) {
                                                    $stmt = autoPrepare($poder, ["id", "id_ficha"], "poderes", $con);
                                                    $stmt["values"][] = $poder["id"];
                                                    $stmt["values"][] = $token;
                                                    $r = $con->prepare("UPDATE poderes SET {$stmt["query"]} WHERE id = ? AND id_ficha in (SELECT id from fichas_personagem where token = ?) ");
                                                    $r->execute($stmt["values"]);
                                                }
                                                $return["success"] = true;
                                            }

                                            if (isset($_DATA["dados"]["rituais"]) && is_array($_DATA["dados"]["rituais"])) {
                                                foreach ($_DATA["dados"]["rituais"] as $ritual) {
                                                    $stmt = autoPrepare($ritual, ["id", "id_ficha"], "rituais", $con);
                                                    $stmt["values"][] = $ritual["id"];
                                                    $stmt["values"][] = $token;
                                                    $r = $con->prepare("UPDATE rituais SET {$stmt["query"]} WHERE id = ? AND id_ficha in (SELECT id from fichas_personagem where token = ?) ");
                                                    $r->execute($stmt["values"]);
                                                }
                                                $return["success"] = true;
                                            }

                                            if (isset($_DATA["dados"]["proficiencias"]) && is_array($_DATA["dados"]["proficiencias"])) {
                                                foreach ($_DATA["dados"]["proficiencias"] as $proficiencia) {
                                                    $stp = autoPrepare($proficiencia, ["id", "id_ficha"], "proeficiencias", $con);
                                                    $stp["values"][] = $proficiencia["id"];
                                                    $stp["values"][] = $token;
                                                    $r = $con->prepare("UPDATE proeficiencias SET {$stp["query"]} WHERE id = ? AND id_ficha in (SELECT id from fichas_personagem where token = ?) ");
                                                    $r->execute($stp["values"]);

                                                }
                                                $return["success"] = true;
                                            }

                                            $stmt = autoPrepare($_DATA["dados"], ["id", "token", "usuario"], "fichas_personagem", con());
                                            $stmt["values"][] = $token;
                                            if (!empty($stmt["query"])) {
                                                $a = $con->prepare("UPDATE fichas_personagem SET {$stmt["query"]} WHERE token = ?");
                                                $a->execute($stmt["values"]);
                                                $return["success"] = true;
                                            }
                                        } else {
                                            $return["msg"] = "Nenhum dado a ser alterado..";
                                            $return["success"] = false;
                                        }
                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = 'Falha ao encontrar ficha.';
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = 'Sem permissão.';
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = 'Sua sessão encerrou.';
                            }
                            break;

                        case "create":
                            $token = cleanstring($_DATA["token"]);
                            if (checksession($session_id)) {
                                $user = checksession($session_id);
                                if (VerificarPermissaoFicha($token, $user)) {
                                    $a = $con->prepare("SELECT * FROM `fichas_personagem` WHERE `token`= ?");
                                    $a->bind_param("s", $token);
                                    $a->execute();
                                    $a = $a->get_result();
                                    if ($a->num_rows) {# Encontrou a ficha
                                        $ficha = mysqli_fetch_assoc($a);
                                        if (isset($_DATA["dados"]) && !empty($_DATA["dados"] && is_array($_DATA["dados"]))) {
                                            $return["success"] = false;
                                            // rituais|poderes|proficiencias|habilidade|armas|dados
                                            if (isset($_DATA["dados"]["armas"]) && is_array($_DATA["dados"]["armas"])) {
                                                foreach ($_DATA["dados"]["armas"] as $i => $arma) {
                                                    if (isset($arma["nome"]) && !empty($arma["nome"])) {
                                                        $nome = cleanstring($arma["nome"], 50);
                                                        $foto = cleanstring($arma["foto"], 300);
                                                        $desc = cleanstring($arma["descricao"], 500);
                                                        $peso = minmax($arma["espaco"], -10, 30);
                                                        $cate = minmax($arma["prestigio"], -10, 30);

                                                        $i = $con->prepare("INSERT INTO inventario(id_ficha, foto, nome, descricao, espaco, prestigio) VALUES ( ? , ? , ? , ? , ? , ?)");
                                                        if ($i->execute([$ficha["id"], $foto, $nome, $desc, $peso, $cate])) {
                                                            $tipo = cleanstring($arma["tipo"], 30);
                                                            $ataque = cleanstring($arma["ataque"], 30);
                                                            $alcance = cleanstring($arma["alcance"], 30);
                                                            $dano = cleanstring($arma["dano"], 30);
                                                            $critico = cleanstring($arma["critico"], 30);
                                                            $recarga = cleanstring($arma["recarga"], 30);
                                                            $especial = cleanstring($arma["especial"], 30);
                                                            $margem = minmax($arma["margem"], 1, 20);
                                                            $iid = $con->insert_id;
                                                            $a = $con->prepare("INSERT INTO armas (item_id, tipo, ataque, alcance, dano, critico, margem, recarga, especial) VALUES (?,?,?,?,?,?,?,?,?);");
                                                            if ($a->execute([$iid, $tipo, $ataque, $alcance, $dano, $critico, $margem, $recarga, $especial])) {
                                                                $r = $con->prepare("Select *,armas.id as id,i.foto as foto From armas left join inventario i on i.id = armas.item_id where armas.id = ? ;");
                                                                $r->execute([$con->insert_id]);
                                                                $r = mysqli_fetch_assoc($r->get_result());
                                                                $return["dados"]["armas"][] = $r;


                                                                $return["success"] = true;
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                            if (isset($_DATA["dados"]["habilidades"]) && is_array($_DATA["dados"]["habilidades"])) {
                                                foreach ($_DATA["dados"]["habilidades"] as $i => $hab) {
                                                    if (isset($hab["nome"]) && !empty($hab["nome"])) {
                                                        $nome = cleanstring($hab["nome"], 50);
                                                        $desc = cleanstring($hab["descricao"], 3000);
                                                        $h = $con->prepare("INSERT INTO habilidades(id_ficha, nome, descricao) VALUES (?,?,?);");
                                                        if ($h->execute([$ficha["id"], $nome, $desc])) {
                                                            $r = $con->prepare("SELECT * FROM habilidades WHERE id = ?");
                                                            $r->execute([$con->insert_id]);
                                                            $r = mysqli_fetch_assoc($r->get_result());
                                                            $return["dados"]["habilidades"][] = $r;


                                                            $return["success"] = true;
                                                        }
                                                    }
                                                }
                                            }
                                            if (isset($_DATA["dados"]["poderes"]) && is_array($_DATA["dados"]["poderes"])) {
                                                foreach ($_DATA["dados"]["poderes"] as $i => $poder) {
                                                    if (isset($poder["nome"]) and !empty($poder["nome"])) {
                                                        $nome = cleanstring($poder["nome"], 50);
                                                        $desc = cleanstring($poder["descricao"], 3000);
                                                        $p = $con->prepare("INSERT INTO poderes(id_ficha, nome, descricao) VALUES (?,?,?);");
                                                        if ($p->execute([$ficha["id"], $nome, $desc])) {
                                                            $r = $con->prepare("SELECT * FROM poderes WHERE id = ?");
                                                            $r->execute([$con->insert_id]);
                                                            $r = mysqli_fetch_assoc($r->get_result());
                                                            $return["dados"]["poderes"][$i] = $r;

                                                            $return["success"] = true;
                                                        }
                                                    }
                                                }
                                            }
                                            if (isset($_DATA["dados"]["itens"]) && is_array($_DATA["dados"]["itens"])) {
                                                foreach ($_DATA["dados"]["itens"] as $i => $item) {
                                                    if (isset($item["nome"]) && !empty($item["nome"])) {
                                                        $nome = cleanstring($item["nome"], 50);
                                                        $foto = cleanstring($item["foto"], 300);
                                                        $desc = cleanstring($item["descricao"], 3000);
                                                        $cate = minmax($item["prestigio"], -10, 30);
                                                        $peso = minmax($item["espaco"], -10, 30);
                                                        $quantidade = minmax($item["quantidade"], 0, 30);
                                                        $i = $con->prepare("INSERT INTO inventario(id_ficha, foto, nome, descricao, quantidade, espaco, prestigio) VALUES (?,?,?,?,?,?,?)");
                                                        if ($i->execute([$ficha["id"], $foto, $nome, $desc, $quantidade, $peso, $cate])) {
                                                            $r = $con->prepare("SELECT * FROM inventario WHERE id = ?");
                                                            $r->execute([$con->insert_id]);
                                                            $r = mysqli_fetch_assoc($r->get_result());
                                                            $return["dados"]["itens"][] = $r;

                                                            $return["success"] = true;
                                                        }
                                                    }
                                                }
                                            }
                                            if (isset($_DATA["dados"]["proficiencias"]) && is_array($_DATA["dados"]["proficiencias"])) {
                                                foreach ($_DATA["dados"]["proficiencias"] as $i => $proficiencia) {
                                                    if (isset($proficiencia["nome"]) && !empty($proficiencia["nome"])) {

                                                        $nome = cleanstring($proficiencia["nome"], 50);
                                                        $p = $con->prepare("INSERT INTO proeficiencias(id_ficha, nome) VALUES (?,?)");

                                                        if ($p->execute([$ficha["id"], $nome])) {
                                                            $r = $con->prepare("SELECT * FROM proeficiencias WHERE id = ?");
                                                            $r->execute([$con->insert_id]);
                                                            $r = mysqli_fetch_assoc($r->get_result());
                                                            $return["dados"]["proficiencias"][$i] = $r;

                                                            $return["success"] = true;
                                                        }
                                                    }
                                                }
                                            }
                                            if (isset($_DATA["dados"]["rituais"]) && is_array($_DATA["dados"]["rituais"])) {
                                                foreach ($_DATA["dados"]["rituais"] as $i => $ritual) {
                                                    if (isset($ritual["nome"]) && !empty($ritual["nome"])) {
                                                        $nome = cleanstring($ritual["nome"], 50);
                                                        $foto = cleanstring($ritual["foto"], 300);
                                                        $circ = cleanstring($ritual["circulo"], 15);
                                                        $elem = cleanstring($ritual["elemento"], 50);
                                                        $exec = cleanstring($ritual["conjuracao"], 30);
                                                        $alca = cleanstring($ritual["alcance"], 30);
                                                        $alvo = cleanstring($ritual["alvo"], 30);
                                                        $dura = cleanstring($ritual["duracao"], 30);
                                                        $resi = cleanstring($ritual["resistencia"], 50);
                                                        $efei = cleanstring($ritual["efeito"], 3000);
                                                        $dano = cleanstring($ritual["dano"], 50);
                                                        $dano2 = cleanstring($ritual["dano2"], 50);
                                                        $dano3 = cleanstring($ritual["dano3"], 50);

                                                        $r = $con->prepare("INSERT INTO rituais(id_ficha, foto, nome, circulo, elemento, conjuracao, alcance, alvo, duracao, resistencia, efeito, dano, dano2, dano3) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                                                        if ($r->execute([$ficha["id"], $foto, $nome, $circ, $elem, $exec, $alca, $alvo, $dura, $resi, $efei, $dano, $dano2, $dano3])) {

                                                            $r = $con->prepare("SELECT * FROM rituais WHERE id = ?");
                                                            $r->execute([$con->insert_id]);
                                                            $r = mysqli_fetch_assoc($r->get_result());
                                                            $return["dados"]["rituais"][$i] = $r;

                                                            $return["success"] = true;
                                                        }
                                                    }
                                                }
                                            }
                                        } else {
                                            $return["msg"] = "Nenhum dado a ser alterado..";
                                            $return["success"] = false;
                                        }
                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = 'Falha ao encontrar ficha.';
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = 'Sem permissão.';
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = 'Sua sessão encerrou.';
                            }
                            break;

                        case "get":
                            $token = cleanstring($_DATA["token"]);
                            if (empty($_DATA["sessid"]) || checksession($session_id)) {
                                $user = checksession($session_id);
                                if (VerificarPermissaoFicha($token, $user)) {
                                    $editable = true;
                                } else {
                                    $editable = false;
                                }
                                $a = $con->prepare("SELECT fichas_personagem.*, u.nome as usuario FROM `fichas_personagem` inner join usuarios u on fichas_personagem.usuario = u.id WHERE fichas_personagem.`token`= ?;");
                                $a->execute([$token]);
                                $a = $a->get_result();
                                if ($a->num_rows) {
                                    $ficha = mysqli_fetch_assoc($a);
                                    if ((int)$ficha["public"] === 1 || $editable) {
                                        $ficha["blockperm"] = !$editable;
                                        $b = $con->prepare("SELECT * FROM `poderes` WHERE `id_ficha` = ? ;");
                                        $b->execute([$ficha["id"]]);
                                        $b = $b->get_result();

                                        $c = $con->prepare("SELECT * FROM `habilidades` WHERE `id_ficha` = ? ;");
                                        $c->execute([$ficha["id"]]);
                                        $c = $c->get_result();

                                        $d = $con->prepare("SELECT * FROM `rituais` WHERE `id_ficha` = ? ;");
                                        $d->execute([$ficha["id"]]);
                                        $d = $d->get_result();

                                        $e = $con->prepare("SELECT i.* FROM inventario i LEFT JOIN armas a ON a.item_id = i.id WHERE a.item_id is null AND i.id_ficha = ? ;");
                                        $e->execute([$ficha["id"]]);
                                        $e = $e->get_result();

                                        $f = $con->prepare("Select *,armas.id as id,i.foto as foto From armas left join inventario i on i.id = armas.item_id where i.id_ficha = ? ;");
                                        $f->execute([$ficha["id"]]);
                                        $f = $f->get_result();

                                        $g = $con->prepare("SELECT * FROM `dados_customizados` WHERE `token_pai` = ? ");
                                        $g->execute([$ficha["token"]]);
                                        $g = $g->get_result();

                                        $h = $con->prepare("SELECT * FROM `proeficiencias` WHERE `id_ficha` = ?;");
                                        $h->execute([$ficha["id"]]);
                                        $h = $h->get_result();


                                        $ficha["habilidades"] = $ficha["poderes"] = $ficha["rituais"] = $ficha["itens"] = $ficha["armas"] = $ficha["dices"] = $atrpericia = $valoratr = [];

                                        $atrpericia["acrobacias"] = "agi";
                                        $atrpericia["adestramento"] = "pre";
                                        $atrpericia["atletismo"] = "for";
                                        $atrpericia["artes"] = "pre";
                                        $atrpericia["atualidades"] = "int";
                                        $atrpericia["ciencia"] = "int";

                                        $atrpericia["crime"] = "agi";
                                        $atrpericia["diplomacia"] = "pre";
                                        $atrpericia["enganacao"] = "pre";
                                        $atrpericia["fortitude"] = "vig";
                                        $atrpericia["furtividade"] = "agi";

                                        $atrpericia["iniciativa"] = "agi";
                                        $atrpericia["intimidacao"] = "pre";
                                        $atrpericia["intuicao"] = "pre";
                                        $atrpericia["investigacao"] = "int";
                                        $atrpericia["luta"] = "for";

                                        $atrpericia["medicina"] = "int";
                                        $atrpericia["ocultismo"] = "int";
                                        $atrpericia["percepcao"] = "pre";
                                        $atrpericia["pilotagem"] = "agi";
                                        $atrpericia["pontaria"] = "agi";

                                        $atrpericia["profissao"] = "int";
                                        $atrpericia["reflexo"] = "agi";
                                        $atrpericia["religiao"] = "pre";
                                        $atrpericia["sobrevivencia"] = "int";
                                        $atrpericia["tatica"] = "int";

                                        $atrpericia["tecnologia"] = "int";
                                        $atrpericia["vontade"] = "pre";


                                        foreach ($atrpericia as $pericia => $atr) {
                                            switch ($atr) {
                                                case "for":
                                                    $valoratr = $ficha["forca"];
                                                    break;
                                                case "agi":
                                                    $valoratr = $ficha["agilidade"] ?: 0;
                                                    break;
                                                case "int":
                                                    $valoratr = $ficha["inteligencia"] ?: 0;
                                                    break;
                                                case "pre":
                                                    $valoratr = $ficha["presenca"] ?: 0;
                                                    break;
                                                case "vig":
                                                    $valoratr = $ficha["vigor"] ?: 0;
                                                    break;
                                            }
                                            if ($valoratr === 0) {
                                                $atrpericia[$pericia] = -2;
                                            } elseif ($valoratr <= 1) {
                                                $atrpericia[$pericia] = $valoratr - 2;
                                            } else {
                                                $atrpericia[$pericia] = $valoratr;
                                            }
                                        }


                                        $ficha["pericias"][] = array("nome" => "acrobacias", "grau" => $ficha["tacrobacias"], "bonus" => $ficha["acrobacias"], "ramo" => false, "atributoChave" => $atrpericia["acrobacias"]);
                                        $ficha["pericias"][] = array("nome" => "adestramento", "grau" => $ficha["tadestramento"], "bonus" => $ficha["adestramento"], "ramo" => false, "atributoChave" => $atrpericia["adestramento"]);
                                        $ficha["pericias"][] = array("nome" => "artes", "grau" => $ficha["tartes"], "bonus" => $ficha["artes"], "ramo" => false, "atributoChave" => $atrpericia["artes"]);
                                        $ficha["pericias"][] = array("nome" => "atletismo", "grau" => $ficha["tatletismo"], "bonus" => $ficha["atletismo"], "ramo" => false, "atributoChave" => $atrpericia["atletismo"]);
                                        $ficha["pericias"][] = array("nome" => "atualidades", "grau" => $ficha["tatualidades"], "bonus" => $ficha["atualidades"], "ramo" => false, "atributoChave" => $atrpericia["atualidades"]);
                                        $ficha["pericias"][] = array("nome" => "ciencia", "grau" => $ficha["tciencia"], "bonus" => $ficha["ciencia"], "ramo" => $ficha["nciencia"], "atributoChave" => $atrpericia["ciencia"]);
                                        $ficha["pericias"][] = array("nome" => "crime", "grau" => $ficha["tcrime"], "bonus" => $ficha["crime"], "ramo" => false, "atributoChave" => $atrpericia["crime"]);
                                        $ficha["pericias"][] = array("nome" => "diplomacia", "grau" => $ficha["tdiplomacia"], "bonus" => $ficha["diplomacia"], "ramo" => false, "atributoChave" => $atrpericia["diplomacia"]);
                                        $ficha["pericias"][] = array("nome" => "enganacao", "grau" => $ficha["tenganacao"], "bonus" => $ficha["enganacao"], "ramo" => false, "atributoChave" => $atrpericia["enganacao"]);
                                        $ficha["pericias"][] = array("nome" => "fortitude", "grau" => $ficha["tfortitude"], "bonus" => $ficha["fortitude"], "ramo" => false, "atributoChave" => $atrpericia["fortitude"]);
                                        $ficha["pericias"][] = array("nome" => "furtividade", "grau" => $ficha["tfurtividade"], "bonus" => $ficha["furtividade"], "ramo" => false, "atributoChave" => $atrpericia["furtividade"]);
                                        $ficha["pericias"][] = array("nome" => "iniciativa", "grau" => $ficha["tiniciativa"], "bonus" => $ficha["iniciativa"], "ramo" => false, "atributoChave" => $atrpericia["iniciativa"]);
                                        $ficha["pericias"][] = array("nome" => "intimidacao", "grau" => $ficha["tintimidacao"], "bonus" => $ficha["intimidacao"], "ramo" => false, "atributoChave" => $atrpericia["intimidacao"]);
                                        $ficha["pericias"][] = array("nome" => "intuicao", "grau" => $ficha["tintuicao"], "bonus" => $ficha["intuicao"], "ramo" => false, "atributoChave" => $atrpericia["intuicao"]);
                                        $ficha["pericias"][] = array("nome" => "investigacao", "grau" => $ficha["tinvestigacao"], "bonus" => $ficha["investigacao"], "ramo" => false, "atributoChave" => $atrpericia["investigacao"]);
                                        $ficha["pericias"][] = array("nome" => "luta", "grau" => $ficha["tluta"], "bonus" => $ficha["luta"], "ramo" => false, "atributoChave" => $atrpericia["luta"]);
                                        $ficha["pericias"][] = array("nome" => "medicina", "grau" => $ficha["tmedicina"], "bonus" => $ficha["medicina"], "ramo" => false, "atributoChave" => $atrpericia["medicina"]);
                                        $ficha["pericias"][] = array("nome" => "ocultismo", "grau" => $ficha["tocultismo"], "bonus" => $ficha["ocultismo"], "ramo" => false, "atributoChave" => $atrpericia["ocultismo"]);
                                        $ficha["pericias"][] = array("nome" => "percepcao", "grau" => $ficha["tpercepcao"], "bonus" => $ficha["percepcao"], "ramo" => false, "atributoChave" => $atrpericia["percepcao"]);
                                        $ficha["pericias"][] = array("nome" => "pilotagem", "grau" => $ficha["tpilotagem"], "bonus" => $ficha["pilotagem"], "ramo" => false, "atributoChave" => $atrpericia["pilotagem"]);
                                        $ficha["pericias"][] = array("nome" => "pontaria", "grau" => $ficha["tpontaria"], "bonus" => $ficha["pontaria"], "ramo" => false, "atributoChave" => $atrpericia["pontaria"]);
                                        $ficha["pericias"][] = array("nome" => "profissao", "grau" => $ficha["tprofissao"], "bonus" => $ficha["profissao"], "ramo" => $ficha["nprofissao"], "atributoChave" => $atrpericia["profissao"]);
                                        $ficha["pericias"][] = array("nome" => "reflexo", "grau" => $ficha["treflexo"], "bonus" => $ficha["reflexo"], "ramo" => false, "atributoChave" => $atrpericia["reflexo"]);
                                        $ficha["pericias"][] = array("nome" => "religiao", "grau" => $ficha["treligiao"], "bonus" => $ficha["religiao"], "ramo" => false, "atributoChave" => $atrpericia["religiao"]);
                                        $ficha["pericias"][] = array("nome" => "sobrevivencia", "grau" => $ficha["tsobrevivencia"], "bonus" => $ficha["sobrevivencia"], "ramo" => false, "atributoChave" => $atrpericia["sobrevivencia"]);
                                        $ficha["pericias"][] = array("nome" => "tatica", "grau" => $ficha["ttatica"], "bonus" => $ficha["tatica"], "ramo" => false, "atributoChave" => $atrpericia["tatica"]);
                                        $ficha["pericias"][] = array("nome" => "tecnologia", "grau" => $ficha["ttecnologia"], "bonus" => $ficha["tecnologia"], "ramo" => false, "atributoChave" => $atrpericia["tecnologia"]);
                                        $ficha["pericias"][] = array("nome" => "vontade", "grau" => $ficha["tvontade"], "bonus" => $ficha["vontade"], "ramo" => false, "atributoChave" => $atrpericia["vontade"]);

                                        foreach ($c as $rf) {
                                            $ficha["habilidades"][] = $rf;
                                        }
                                        foreach ($b as $rf) {
                                            $ficha["poderes"][] = $rf;
                                        }
                                        foreach ($d as $rf) {
                                            $ficha["rituais"][] = $rf;
                                        }
                                        foreach ($e as $rf) {
                                            $ficha["itens"][] = $rf;
                                        }
                                        foreach ($f as $rf) {
                                            $ficha["armas"][] = $rf;
                                        }
                                        foreach ($g as $d) {
                                            $ficha["dices"][] = $d;
                                        }
                                        foreach ($h as $d) {
                                            $ficha["proficiencias"][] = $d;
                                        }
                                        $return["success"] = true;
                                        $return["ficha"] = $ficha;

                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = "Sem permissão.";
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = "Ficha não encontrada.";
                                }

                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Sua sessão encerrou.";
                            }
                            break;

                        case "delete":
                            $token = cleanstring($_DATA["token"]);
                            if (checksession($session_id)) {
                                $user = checksession($session_id);
                                if (VerificarPermissaoFicha($token, $user)) {

                                    $a = $con->prepare("SELECT * FROM `fichas_personagem` WHERE `token`= ? AND `usuario` = ?;");
                                    $a->bind_param("si", $token, $user);
                                    $a->execute();
                                    $a = $a->get_result();
                                    if ($a->num_rows) {# Encontrou a ficha
                                        if (isset($_DATA["dados"]) && !empty($_DATA["dados"] && is_array($_DATA["dados"]))) {
                                            $return["success"] = false;


                                            if (isset($_DATA["dados"]["habilidades"]) && is_array($_DATA["dados"]["habilidades"])) {
                                                foreach ($_DATA["dados"]["habilidades"] as $hab) {
                                                    $r = $con->prepare("DELETE FROM habilidades WHERE id = ? AND id_ficha in (SELECT id FROM fichas_personagem WHERE token =?)");
                                                    $r->execute([$hab["id"], $token]);
                                                }
                                                $return["success"] = true;
                                            }
                                            if (isset($_DATA["dados"]["poderes"]) && is_array($_DATA["dados"]["poderes"])) {
                                                foreach ($_DATA["dados"]["poderes"] as $poder) {
                                                    $r = $con->prepare("DELETE FROM poderes WHERE id = ? AND id_ficha in (SELECT id from fichas_personagem where token = ?) ");
                                                    $r->execute([$poder["id"], $token]);
                                                }
                                                $return["success"] = true;
                                            }
                                            if (isset($_DATA["dados"]["itens"]) && is_array($_DATA["dados"]["itens"])) {
                                                foreach ($_DATA["dados"]["itens"] as $item) {
                                                    $r = $con->prepare("DELETE FROM inventario WHERE id = ? AND id_ficha in (SELECT id from fichas_personagem where token = ?) ");
                                                    $r->execute([$item["id"], $token]);
                                                }
                                                $return["success"] = true;
                                            }

                                            if (isset($_DATA["dados"]["armas"]) && is_array($_DATA["dados"]["armas"])) {
                                                foreach ($_DATA["dados"]["armas"] as $arma) {
                                                    $q = $con->prepare("DELETE from inventario WHERE id in (SELECT item_id FROM armas WHERE id = ?) AND id_ficha  in (SELECT id from fichas_personagem where token = ?);");
                                                    $q->execute([$arma["id"], $token]);
                                                    $return["success"] = true;
                                                }
                                            }
                                            if (isset($_DATA["dados"]["rituais"]) && is_array($_DATA["dados"]["rituais"])) {
                                                foreach ($_DATA["dados"]["rituais"] as $ritual) {
                                                    $r = $con->prepare("DELETE FROM rituais WHERE id = ? AND id_ficha in (SELECT id from fichas_personagem where token = ?) ");
                                                    $r->execute([$ritual["id"], $token]);
                                                }
                                                $return["success"] = true;
                                            }

                                            if (isset($_DATA["dados"]["proficiencias"]) && is_array($_DATA["dados"]["proficiencias"])) {
                                                foreach ($_DATA["dados"]["proficiencias"] as $proficiencia) {

                                                    $r = $con->prepare("DELETE FROM proeficiencias WHERE id = ? AND id_ficha in (SELECT id FROM fichas_personagem WHERE token = ?)");
                                                    $r->execute([$proficiencia["id"], $token]);

                                                }
                                                $return["success"] = true;
                                            }
                                        } else {
                                            $return["msg"] = "Nenhum dado a ser alterado..";
                                            $return["success"] = false;
                                        }
                                    } else {
                                        $return["success"] = false;
                                        $return["msg"] = 'Falha ao encontrar ficha.';
                                    }
                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = 'Sem permissão.';
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = 'Sua sessão encerrou.';
                            }
                            break;
                    }
                    break;
            }
            break;
        case "etc":
            switch ($subcategory) {
                case "foto":
                    switch ($action) {
                        case "upload":
                            if (isset($_FILES["file"])) {
                                $file_size = $_FILES['file']['size'];
                                if (($file_size !== 0 && $file_size < 1024 * 1024)) {
                                    $url = save_image($_FILES["file"], $type);
                                    if ($url) {
                                        $return["url"] = $url;
                                        $return["success"] = true;
                                        $return["msg"] = "Sucesso!";
                                    } else {
                                        $return["url"] = "";
                                        $return["success"] = false;
                                        $return["msg"] = "Falha!";
                                    }
                                } else {
                                    $return["url"] = "";
                                    $return["success"] = false;
                                    $return["msg"] = "Arquivo grande (>1MB)";
                                }
                            } else {
                                $return["url"] = "";
                                $return["success"] = false;
                                $return["msg"] = "Arquivo não encontrado.";
                            }
                            break;
                    }
                    break;
                case "dices":
                    switch ($action) {
                        case "create":
                            $nome = cleanstring($_DATA["nome"], 20);
                            $dado = cleanstring($_DATA["dado"], 50);
                            $dano = minmax($_DATA["dano"], 0, 1);
                            $global = minmax($_DATA["global"], 0, 1);
                            $token = $global ? "" : cleanstring($_DATA["token"], 36);
                            $user = checksession($session_id);


                            if ($user) {
                                $c = $con->query("SELECT uuid_short()");
                                $c = mysqli_fetch_array($c);
                                $d = $con->prepare("INSERT INTO dados_customizados (token, owner, nome, dado, foto, dano, token_pai) VALUES (?,?,?,?,5,?,?)");
                                if ($d->execute([$c[0], $user, $nome, $dado, $dano, $token])) {
                                    $return["success"] = true;
                                    $return["msg"] = "Dado criado.";

                                    $f = $con->prepare("SELECT * FROM dados_customizados WHERE token = ? ");
                                    $f->execute([$c[0]]);
                                    $f = $f->get_result();
                                    $dados = [];
                                    foreach ($f as $dado) {
                                        unset($dado["owner"]);
                                        $dados[] = $dado;
                                    }
                                    $return["dados"]["dices"] = $dados;
                                    $return["msg"] = "Total: " . $f->num_rows;
                                    $return["success"] = $f->num_rows ? 1 : 0;


                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = "Houve uma falha.";
                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Sem permissão.";

                            }


                            break;
                        case "get":
                            $token = cleanstring($_DATA["token"]);
                            $user = checksession($session_id);

                            $d = $con->prepare("SELECT * FROM dados_customizados WHERE token_pai = ? OR owner = ?");
                            $d->execute([$token, $user]);
                            $d = $d->get_result();
                            if ($d->num_rows) {
                                $dados = [];
                                foreach ($d as $dado) {
                                    unset($dado["owner"]);
                                    $dados[] = $dado;
                                }
                                $return["dados"]["dices"] = $dados;
                                $return["msg"] = "Total: " . $d->num_rows;
                                $return["success"] = true;
                            } else {
                                $return["success"] = true;
                                $return["dados"]["dices"] = [];
                                $return["msg"] = "Nenhum dado encontrado.";
                            }
                            break;
                        case "delete":

                            $token = cleanstring($_DATA["token"]);
                            $user = checksession($session_id);
                            if ($user) {
                                if (isset($_DATA["dados"]["dices"]) && is_array($_DATA["dados"]["dices"])) {
                                    $return["success"] = false;
                                    foreach ($_DATA["dados"]["dices"] as $dice) {
                                        $r = $con->prepare("DELETE FROM dados_customizados WHERE owner = ? and token = ?");
                                        $r->execute([$user, $dice["token"]]);
                                        if ($r->affected_rows) $return["success"] = true;
                                    }

                                }
                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Sem permissão.";
                            }
                            break;
                        case "submit":

                            $dado = array("dado" => $_DATA["dado"]);
                            $token = cleanstring($_DATA["token"]);
                            $user = checksession($session_id);
                            if ($user) {
                                if (VerificarPermissaoFicha($token, $user)) {
                                    $f = $con->prepare("SELECT * FROM fichas_personagem WHERE token = ?");
                                    $f->execute([$token]);
                                    $ficha = mysqli_fetch_assoc($f->get_result());
                                    $m = $con->prepare("SELECT * FROM missoes WHERE id in (SELECT id_missao FROM ligacoes WHERE id_ficha = ?)");
                                    $m->execute([$ficha["id"]]);
                                    $m = $m->get_result();
                                    if ($m->num_rows) {
                                        $missao = mysqli_fetch_assoc($m);
                                        $dado["ficha"] = $ficha["token"];
                                        $dado["foto"] = $ficha["foto"];
                                        $dado["dado"]["nome"] = cleanstring($_DATA["nome"]);
                                        $dado["nome"] = $ficha["nome"];
                                        $d = $con->prepare("INSERT INTO dados_rolados_mestre(dados, missao, token) VALUES (?,?,?)");

                                        $jsondado = json_encode($dado);
                                        $d->execute([$jsondado, $missao["id"], $ficha["token"]]);
                                        $return["success"] = true;
                                        $return["msg"] = "Salvo";
                                    } else {
                                        $return["success"] = true;
                                        $return["msg"] = "Essa ficha não tem missão.";
                                    }

                                } else {
                                    $return["success"] = false;
                                    $return["msg"] = "Sem permissão.";
                                }

                            } else {
                                $return["success"] = false;
                                $return["msg"] = "Sua sessão encerrou.";
                            }
                            break;
                        case "update":
                            if (checksession($session_id)) {
                                $user = checksession($session_id);
                                if (isset($_DATA["dados"]["dices"]) && is_array($_DATA["dados"]["dices"])) {
                                    foreach ($_DATA["dados"]["dices"] as $dice) {
                                        $stmt = autoPrepare($dice, ["token", "token_pai", "owner"], "dados_customizados", $con);
                                        $stmt["values"][] = $dice["token"];
                                        $stmt["values"][] = $user;
                                        $r = $con->prepare("UPDATE dados_customizados SET {$stmt["query"]} WHERE token = ? AND owner = ?");
                                        $r->execute($stmt["values"]);

                                    }
                                    $return["success"] = true;
                                } else {
                                    $return["msg"] = "Objeto não compatível";
                                    $return["success"] = false;

                                }
                            } else {
                                $return["msg"] = "Sua sessão encerrou.";
                                $return["success"] = false;
                            }
                            break;
                    }
                    break;
            }
            break;
    }
} else {
    notFound:
    $return["success"] = false;
    $return["msg"] = "Nenhuma query encontrada.";
}
$return["data"] = $_DATA;

echo json_encode($return, JSON_PRETTY_PRINT);
//http_response_code($data["success"]?200:404);