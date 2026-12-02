<?php

// registers the theme's pll_e()/pll__() strings with Polylang (Lingue > Traduzioni)

if (!defined('ABSPATH')) exit;

add_action('init', function() {
    if (!function_exists('pll_register_string')) return;

    $group = 'Studio Spira';

    $strings = [
        'A cura di',
        'Anno',
        'Anno inizio',
        'Anno fine',
        'Articoli',
        'Budget',
        'Categoria',
        'Chiudi',
        'Cognome',
        'Committenza',
        "Destinazione d'uso",
        'Cookie Policy',
        'Design e Sviluppo',
        'Editore',
        'Fasi',
        'Interventi di %s',
        'Tutti i servizi',
        'Email',
        'Esplora intervento',
        'Filtri',
        'Fondazione',
        'Galleria',
        'Hai un edificio storico da restaurare?',
        'Indirizzo',
        'Interventi in evidenza',
        'Interventi',
        'Invia',
        'ISBN',
        'Leggi articolo',
        'Menu',
        'Messaggio',
        'Nessun intervento corrispondente ai filtri',
        'Mostra altri',
        'Nome',
        'Pagine',
        'Parlaci del tuo edificio',
        'Privacy policy',
        'Privacy Policy',
        'Politica per la parità di genere',
        'si apre in una nuova scheda',
        'Vai al contenuto',
        'Navigazione principale',
        'Note legali',
        'Apri foto %d',
        'Interventi trovati: %d',
        'Prossimo intervento',
        'Pubblicazioni',
        'Reset filtri',
        'Scopri chi siamo',
        'Sede',
        'Telefono',
        'Tutti gli interventi',
        "Con l'invio del presente modulo acconsento al trattamento dei dati unicamente per la richiesta in oggetto. Consenso esplicito secondo il GDPR 679/2016. Leggi l'informativa sulla",
        'Messaggio inviato, grazie! Ti risponderemo il prima possibile.',
        'Non è stato possibile inviare il messaggio. Controlla i campi obbligatori e riprova.',
        'Apri link',
        'Foto precedente',
        'Foto successiva',
        'Interventi di restauro e recupero',
        'Posizione',
        'Download',
        'Servizio',
        'Servizi',
        'Team',
        'Nuovo messaggio dal form contatti',
        'Ciao %s,',
        'Grazie per averci scritto. Abbiamo ricevuto il tuo messaggio e ti risponderemo il prima possibile.',
        'Messaggio ricevuto',
        'Abbiamo ricevuto il tuo messaggio',
    ];

    foreach ($strings as $string) {
        pll_register_string($string, $string, $group);
    }
});
