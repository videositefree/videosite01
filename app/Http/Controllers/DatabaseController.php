<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Support\DatabaseStatus;
use App\Support\EnvWriter;

use Illuminate\Support\Facades\Artisan;

use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Schema;


class DatabaseController extends Controller
{

     //============================================ INDEX CHECK DATABASE TABLE IF ERROR TRY ADD ONE MORE TIME ===================================== //
    public function migrations_db(){

        if (in_array(DatabaseStatus::check(), ['no_connection', 'no_database'])) {
            return redirect(url('/'));
        }

        // migrate zamiast migrate:fresh - nie kasuje istniejących danych
        Artisan::call('migrate', ['--force' => true]);

        return redirect(url('/'));

    }

    //==================================================================== END ============================================================= //





    //============================================ INDEX CHECK DATABASE CONNECTION ===================================== //
     public function connection_db(){


      return view('install.manually');
      
        
    }
    
    //==================================================================== END ============================================================= //


    //============================================ CONFIG INSTALL.MANUALLY ===================================== //

    public function config_db(Request $request){

        $validator = validator($request->all(), [
            'host' => ['required', 'regex:/^[A-Za-z0-9_.\-]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'regex:/^[A-Za-z0-9_]+$/'],
            'username' => ['required', 'not_regex:/["\r\n]/'],
            'password' => ['nullable', 'not_regex:/["\r\n]/'],
        ]);

        if ($validator->fails()) {
            return redirect(url('/connection_db'))->with('db_error', 'Niepoprawne dane w formularzu.');
        }

        $data = $validator->validated();
        $data['password'] = (string) ($data['password'] ?? '');

        // najpierw test nowych danych, dopiero potem zapis
        foreach ($data as $key => $value) {
            config(["database.connections.mysql.$key" => $value]);
        }

        if (DatabaseStatus::check() === 'no_connection') {
            return redirect(url('/connection_db'))
                ->with('db_error', 'Błąd połączenia z bazą danych. Sprawdź host, port, użytkownika i hasło.');
        }

        EnvWriter::set([
            'DB_HOST' => $data['host'],
            'DB_PORT' => $data['port'],
            'DB_DATABASE' => $data['database'],
            'DB_USERNAME' => $data['username'],
            'DB_PASSWORD' => $data['password'],
        ]);
        Artisan::call('config:clear');

        return redirect(url('/'));

    }



    public function install_db(){

        // create db and migrations -> manually_create_db blade
        Artisan::call('db:create');

        $requiredDirectories = [
            '../../filmy/' => 'Niestety nie możemy utworzyć folderu filmy!',

            '../../filmy/short' => 'Niestety nie możemy utworzyć folderu filmy!</br>
            Niestety nie możemy utworzyć folderu filmy/short!</br>',

            '../../filmy/conversion' => 'Niestety nie możemy utworzyć folderu filmy!</br>
            Niestety nie możemy utworzyć folderu filmy/conversion!</br>',

            '../../filmy/conversion/cut_delete' => 'Niestety nie możemy utworzyć folderu filmy!</br>
            Niestety nie możemy utworzyć folderu filmy/conversion!</br>
            Niestety nie możemy utworzyć folderu filmy/conversion/cut_delete!</br>',

            '../../filmy/thumbnail' => 'Niestety nie możemy utworzyć folderu filmy!</br>
            Niestety nie możemy utworzyć folderu filmy/thumbnail!</br>',

            '../../filmy/thumbnail/stars' => 'Niestety nie możemy utworzyć folderu filmy!</br>
            Niestety nie możemy utworzyć folderu filmy/thumbnail!</br>
            Niestety nie możemy utworzyć folderu filmy/thumbnail/stars!</br>',

            '../../filmy/thumbnail/studios' => 'Niestety nie możemy utworzyć folderu filmy!</br>
            Niestety nie możemy utworzyć folderu filmy/thumbnail</br>!
            Niestety nie możemy utworzyć folderu filmy/thumbnail/studios!</br>',

            '../../filmy/thumbnail/tags' => 'Niestety nie możemy utworzyć folderu filmy!</br>
            Niestety nie możemy utworzyć folderu filmy/thumbnail!</br>
            Niestety nie możemy utworzyć folderu filmy/thumbnail/tags!</br>',

            '../../filmy/cut' => 'Niestety nie możemy utworzyć folderu filmy!</br>
            Niestety nie możemy utworzyć folderu filmy/cut!</br>',
        ];

        foreach ($requiredDirectories as $path => $errorMessage) {
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            if (!file_exists($path)) {
                return redirect()->back()->with('msg_errors', $errorMessage);
            }
        }

        return redirect(url('/migrations_db'));
    
    }



}
