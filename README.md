# mB GetTerms Consent

Plugin WordPress leggero per installare il CMP **GetTerms** senza il plugin ufficiale, con il banner come primo script dell'`<head>` e Google Tag Manager subito dopo. Pensato per Google Consent Mode v2 gestito in GTM.

## Cosa fa

- Stampa nell'head, prima di ogni altro script accodato da WordPress:
  1. preload + **blocker** GetTerms (sincrono)
  2. **widget** GetTerms (async)
  3. **Google Tag Manager** (opzionale), più il noscript dopo `<body>`
- Configurazione con **token GetTerms** (come il plugin ufficiale) oppure incollando l'**embed code**.
- Lingua fissa, oppure che segue la lingua della pagina (WPML, Polylang, TranslatePress), più il rilevamento automatico (`?auto=true`).
- Policy via shortcode: `[mb_getterms_policy type="privacy|cookie|terms" lang="it"]`, più gli shortcode compatibili con il plugin ufficiale (`[getterms_privacy_it]`...).
- Esclude banner e GTM dagli editor visuali (WPBakery, Elementor, Divi, Bricks...).
- Esclude gli script GetTerms dalle ottimizzazioni (WP Rocket, SiteGround Speed Optimizer, LiteSpeed, Autoptimize, Perfmatters, Cloudflare Rocket Loader).
- Mostra un avviso se ci sono altri CMP attivi (Complianz, Cookiebot, CookieYes, iubenda...) o plugin che potrebbero inserire GTM due volte.
- Ha il pulsante **Verifica homepage**, che controlla che il banner ci sia una sola volta e sia il primo script, che GTM ci sia una sola volta e venga caricato dopo il banner, e che non ci siano altri CMP.
- Si aggiorna automaticamente dalle release di questo repository.
- **Pulsante preferenze cookie** (quello fisso che riapre il banner): stile originale GetTerms oppure **personalizzato**, con forma quadrata o tonda, colori di sfondo, del passaggio del mouse e dell'icona, dimensioni, angolo dello schermo (alto o basso, sinistra o destra: alto dalla 1.6.0) e distanze. Il widget GetTerms usa uno Shadow DOM che il CSS del tema non raggiunge: il plugin inserisce lo stile direttamente nel widget e lo ripristina quando il widget si ridisegna. Il pulsante resta quello originale, con la stessa funzione e la stessa accessibilità.
- **Link alle policy nel banner**: puoi scegliere le pagine del sito (Cookie Policy e Privacy Policy) a cui far puntare i link del banner, al posto delle pagine ospitate da GetTerms. Dalla 1.4.11 i link si aprono in una nuova scheda e vengono sostituiti anche i segnaposto rimasti dalle proprietà demo (dominio «xxx-…», es. xxx-dominio.it).
- Pagina impostazioni a schede (Generale, Google Tag Manager, Aspetto, Policy, Verifica), con l'anteprima dal vivo del pulsante preferenze (gli angoli si cliccano) e della posizione del banner. Il pulsante Salva resta sempre visibile e segnala le modifiche non salvate.
- **Posizione del banner** (dalla 1.6.0, scheda Aspetto → *Banner*): in alto o in basso, a sinistra, al centro o a destra, con distanza dal bordo e dai lati. Valori separati per desktop, tablet (fino a 1024 px) e telefono (fino a 600 px): i campi vuoti ereditano dal desktop, e su desktop seguono GetTerms. Vale per gli stili card e pill; lo stile a tutta larghezza segue solo alto o basso, popup e TCF restano al centro. Le distanze sono quelle reali dal bordo dello schermo.
- **Posizione diversa in alcune pagine** (dalla 1.6.0): una seconda posizione per la home e/o le pagine scelte, ad esempio in alto in home per non coprire foto e titolo. È compatibile con la cache di pagina.
- **Banner compatto** (dalla 1.6.0): larghezza massima, spazio interno, altezza dei pulsanti e pulsanti su una riga (larghi uguali, vanno a capo solo se il testo non ci sta). Le misure valgono allo stesso modo per Accetta, Rifiuta e Preferenze.
- **Convivenza con le barre fisse** (dalla 1.6.0): pulsante e banner si spostano da soli se il tema imposta una variabile CSS (vedi *Personalizzare dal tema*).
- **Angoli dei pulsanti del banner**: raggio in px per i pulsanti Accetta / Rifiuta / Preferenze / Salva, sia nel banner sia nella finestra preferenze (vuoto = come impostato in GetTerms).
- **Angoli del banner** (dalla 1.4.6): raggio in px del banner (card, pill o popup) e della finestra preferenze; 0 = squadrati, vuoto = come impostato in GetTerms.
- **Pulsante preferenze solo in home** (dalla 1.4.6, scheda Aspetto): nelle altre pagine il pulsante non compare e la scelta si cambia da un link «Preferenze cookie».
- **Pulsante preferenze nascosto su telefono** (dalla 1.6.0, scheda Aspetto): solo nelle pagine che contengono un link `#preferenze-cookie` o `#cookie-preferences`, ad esempio nel menu. Dove il link manca il pulsante resta, perché cambiare scelta deve essere sempre possibile.
- **Link «Preferenze cookie»** (dalla 1.4.6): una voce di menu personalizzata con URL `#preferenze-cookie` (es. nel menu del footer) riapre il banner; in alternativa lo shortcode `[mb_getterms_preferences_link]` (testo nella lingua del banner, oppure `testo="..."`).
- **Liste prodotti per GTM4WP** (opzione nella scheda Google Tag Manager, spenta di default): molti temi (Impreza, XStore...) disegnano shop e categorie con una griglia propria che non chiama l'hook di WooCommerce usato da GTM4WP, quindi `view_item_list` non parte. Con l'opzione attiva, sulle pagine shop, categoria, tag e ricerca il plugin aggiunge i dati prodotto di GTM4WP che mancano (generati da GTM4WP stesso, senza doppioni) e l'evento torna a funzionare. Non copre caroselli o griglie in pagine normali, né i prodotti caricati con "carica altri".
- **Consenso per Facebook for WooCommerce** (dalla 1.5.0, opzione nella scheda Google Tag Manager, spenta di default, visibile solo se il plugin è attivo): pixel e Conversions API restano fermi finché il visitatore non accetta la categoria Marketing e si fermano di nuovo alla revoca. Funziona anche con la cache di pagina: lo stato iniziale lo scrive uno script in testa all'head, e le pagine generate per chi ha accettato non vengono salvate nella cache condivisa. Toglie anche il pixel `<noscript>`. Provata con la 3.7.10. Dopo averla accesa: togli eventuale codice equivalente dal functions.php e classifica come essenziale il cookie `wc_facebook_signals_state` in GetTerms. Gli acquisti confermati al server solo dal gestore di pagamento, senza il browser del cliente, non vengono inviati dalla Conversions API: il consenso in quel momento non è leggibile.
- **Elenco dei cookie sotto la Cookie Policy** (scheda Policy, attivo di default, dalla 1.4.5): la Cookie Policy di GetTerms descrive solo le categorie, mentre l'elenco dei singoli cookie sta nel pannello preferenze del banner. Il plugin legge gli stessi dati che usa il banner (cookie e altro archivio del sito classificati in *Cookie Management*, con le intestazioni nella lingua del banner) e li mostra in una tabella sotto lo shortcode della Cookie Policy, divisi per categoria con nome, descrizione, piattaforma e durata, più il pulsante «Gestisci le preferenze sui cookie» che riapre il pannello del banner. Si aggiorna da solo a ogni scansione. Per metterlo altrove: `[mb_getterms_cookie_list]`. Le descrizioni dei cookie arrivano da GetTerms in inglese.
- **Testi legali con lo stile del sito** (dalla 1.6.0, scheda Policy, **acceso di default**): GetTerms impone il carattere `sans-serif` e titoli molto grandi; con l'opzione accesa le policy usano carattere e titoli del tema. Dimensioni H1–H4 facoltative. Classi e attributi del riquadro non cambiano, quindi i CSS già scritti nei temi figli continuano a valere.
- **Nascondi il titolo della policy** (dalla 1.6.0, scheda Policy, spento di default): evita il doppio titolo quando la pagina ha già il suo. Vale per Privacy e Cookie Policy; i Termini lo tengono, perché di solito stanno sotto i dati aziendali. Caso per caso: `[mb_getterms_policy type="privacy" titolo="no"]` oppure `titolo="si"`.
- **Svuotamento della cache** (dalla 1.6.0): se salvi un'impostazione che cambia il sito, il plugin svuota la cache di SiteGround, WP Rocket e LiteSpeed. Con altri sistemi va svuotata a mano.
- **Avvisi di doppio GTM** (dalla 1.4.7): gli avvisi su altri CMP compaiono sempre; quelli su GTM solo se la homepage carica davvero GTM o gtag più di una volta (verifica in cache per 12 ore, rifatta quando cambiano impostazioni o plugin). WPCode e Header Footer Code Manager non danno più avviso solo perché sono attivi: il plugin legge gli snippet attivi e segnala per nome quelli che contengono GTM o gtag. Se la homepage non si può scaricare, valgono gli avvisi basati sui plugin. Limite: si controlla solo la homepage.
- **gtag.js di plugin noti** (dalla 1.4.8): il gtag inserito da Google for WooCommerce (conversione acquisto AW-…) o da Site Kit non conta più come doppio caricamento; in Diagnostica compare come informazione, con il promemoria di non avere la stessa conversione anche in GTM. Gli altri gtag.js fuori da GTM danno un avviso separato da quello del doppio GTM, con l'ID. Un gtag voluto si dichiara con il filtro `mb_gt_expected_gtag_ids` (array ID => descrizione).
- **Lingua inglese** (dalla 1.4.8): in modalità "lingua del sito", se GetTerms non ha la variante esatta (es. en_GB) si usa en-us o en-gb prima delle altre. Dalla 1.4.10, per en_GB si usa la variante che GetTerms chiama «English (UK)» (codice en_au).
- **Sincronizzazione automatica** (dalla 1.4.9): una volta al giorno il plugin riscarica da GetTerms policy, lingue e banner (con il token; le impostazioni del sito non cambiano). Se GetTerms non risponde restano i dati precedenti. Se una pagina usa lo shortcode di una policy eliminata su GetTerms, in bacheca compare un avviso con i link alle pagine; ai visitatori la policy mancante non mostra nulla (né riquadro vuoto né shortcode grezzo).
- **Template GTM v1.1** (dalla 1.4.9): tracciano anche i Gravity Forms con pagina di ringraziamento. Nella conferma del form (tipo Pagina o Reindirizzamento), in *Query string*, scrivi `mb_form={form_id}`: partono gli stessi tag GA4/Ads/Meta della conferma a messaggio, poi il parametro viene tolto dall'indirizzo.
- **Resta attivo dopo gli aggiornamenti**: se WordPress lo disattiva durante l'aggiornamento, il plugin si riattiva da solo (dalla 1.1.0 in poi; l'aggiornamento *alla* 1.1.0 parte ancora dal codice 1.0.1).

Finché non spunti **Attiva sul sito**, il plugin non stampa nulla: puoi configurarlo in anticipo senza toccare il sito.

## Personalizzare dal tema

Prima di scrivere codice guarda le opzioni della scheda Aspetto: dalla 1.6.0 coprono quasi tutto.

**Variabili CSS** (si impostano nel CSS del tema, su `html` o `body`, e attraversano lo Shadow DOM del banner):

| Variabile | Effetto |
|---|---|
| `--mb-gt-offset-bottom` | alza il pulsante preferenze e il banner quando sono in basso, ad esempio sopra una barra fissa |
| `--mb-gt-offset-top` | li abbassa quando sono in alto, ad esempio sotto una testata fissa |
| `--mb-gt-banner-y`, `--mb-gt-banner-x` | sostituiscono le distanze del banner impostate nel pannello (accettano anche `clamp()`) |

```css
/* Su telefono c'è una barra fissa alta 50px: pulsante cookie e banner salgono sopra */
@media (max-width:600px){ html{ --mb-gt-offset-bottom:50px } }
```

**Filtro `mb_gt_widget_css`** (PHP, functions.php del tema figlio): aggiunge CSS dentro il banner, che il CSS del sito non raggiunge. Il CSS aggiunto in coda vince: gli stili del plugin per posizione, misure (dalla 1.6.0) e pulsante preferenze (dalla 1.6.1) non usano `!important` e hanno una specificità bassa, quindi basta scrivere la regola sulla classe, ad esempio `.gt-cookie-reopen-btn{…}`. Le regole già scritte con `!important` continuano a valere.

## Aggiornare dalla 1.5.0 alla 1.6.0

- Opzioni, shortcode, filtri, classi e ID restano gli stessi. La vecchia «Distanza dal basso» viene convertita da sola e il banner resta dov'era.
- Cambia una sola cosa visibile: le pagine delle policy prendono carattere e titoli del tema. Controllale dopo l'aggiornamento; per tornare come prima spegni *Policy → Carattere e titoli del tema*.
- Se il tema figlio contiene codice per spostare il banner o per il carattere delle policy, può essere tolto dopo aver impostato le opzioni equivalenti: una cosa alla volta, verificando desktop e telefono.

## Procedura di lavoro (skill)

In `skills/getterms-gtm-setup/SKILL.md` c'è la procedura completa da seguire per ogni installazione o migrazione: analisi (tipo di sito vetrina/e-commerce, pagamenti, form), GetTerms, GTM (con GTM4WP per WooCommerce), sito, verifica e chiusura. Si può caricare come skill in Claude o usare come checklist. Contiene solo indicazioni generiche, nessun dato dei clienti.

## Installazione su un sito

1. Scarica `mb-getterms.zip` dall'ultima [release](../../releases/latest), poi in WordPress vai su Plugin → Aggiungi nuovo → Carica.
2. In Impostazioni → GetTerms (mB), incolla il token GetTerms e premi **Collega / Sincronizza**.
3. Configura la lingua e, se serve, l'ID GTM. **Non attivare ancora.**
4. Prepara il container GTM (vedi sotto) **senza pubblicarlo**.
5. Se GTM era inserito da un altro plugin (Complianz, GTM4WP, Site Kit, WPCode...) o dal tema, toglilo da lì.
6. Disattiva il vecchio CMP, poi spunta **Attiva sul sito** e salva.
7. Pubblica il container GTM.
8. Svuota le cache (plugin, hosting, CDN) e premi **Verifica homepage**.
9. Controlla il Consent Mode con GTM Preview / Tag Assistant: senza scelta tutto *denied* tranne security storage, dopo l'accettazione tutto *granted*.
10. Sostituisci le pagine Cookie Policy e Privacy con gli shortcode delle policy GetTerms (sotto la Cookie Policy compaiono da soli l'elenco dei cookie e il pulsante preferenze).

## Configurazione GTM

- **Admin → Impostazioni container:** attiva *Consent Overview*.
- **Tag "GetTerms CMP"** (Community Template Gallery):
  - trigger *Consent Initialization – All Pages*;
  - **non** spuntare l'installazione del banner via GTM, perché lo installa già il plugin;
  - stato di consenso di default: lasciare quello predefinito (solo security storage *granted*).
- **Google tag / GA4 / Google Ads:**
  - *No additional consent required* (advanced consent mode);
  - trigger *Initialization – All Pages* più evento personalizzato `consentUpdate`;
  - *Tag firing options*: Once per page.
- **Tag non-Google** (Clarity, Meta Pixel, LinkedIn, Hotjar...): *Require additional consent for tag to fire*, con le stesse modalità di attivazione.

## Template GTM

Nella cartella [`gtm-templates`](gtm-templates) ci sono due container pronti da importare in GTM (Amministrazione → Importa container → *Unisci* → *Rinomina in conflitto*):

- `mB-GTM-Template-SitoWeb.json`: GetTerms Consent Mode, GA4, Google Ads, Meta, Gravity Forms (4 slot), click su telefono, email e WhatsApp;
- `mB-GTM-Template-Ecommerce.json`: come sopra, più l'e-commerce WooCommerce via GTM4WP (eventi GA4, conversione Ads Acquisto con conversioni avanzate, eventi Meta).

Si compilano solo le costanti della cartella **01 ⚙️ Configurazione**; `-` = spento. Dettagli in [`gtm-templates/LEGGIMI.md`](gtm-templates/LEGGIMI.md). Si scaricano da Impostazioni → GetTerms (mB) → scheda Google Tag Manager: il plugin prende sempre l'ultima versione da GitHub (ramo `main`), anche se il plugin non è aggiornato; senza connessione usa la copia inclusa.

## Rilasciare una nuova versione

1. Aggiorna la versione in `mb-getterms.php`, in **due** punti: l'header `Version:` e la costante `MB_GT_VERSION`.
2. Esegui commit e push.
3. Pubblica la release **dal sito GitHub**: Releases → *Draft a new release* → tag `v1.0.1` (nuovo) → *Publish release*.
   Non serve creare il tag a mano: la release lo crea da sola. La GitHub Action parte una sola volta alla pubblicazione.
   Se lo zip non compare, vai su Actions → Release → *Run workflow*, inserisci il tag e rilancia.
4. La GitHub Action controlla che le versioni coincidano, crea `mb-getterms.zip` e pubblica la release.
5. Entro 6 ore, oppure con *Bacheca → Aggiornamenti → Controlla di nuovo*, i siti mostrano l'aggiornamento.

Il repository deve restare **pubblico**. Se diventasse privato, servirebbe un token in `wp-config.php` (`MB_GT_GITHUB_TOKEN`) e il download degli asset andrebbe adattato.

## Note

- Gli script inseriti a mano nel `header.php` del tema **prima** di `wp_head()` restano sopra il banner: vanno spostati o eliminati.
- Content Security Policy rigida con nonce: il plugin non aggiunge nonce, quindi va usato l'embed manuale.
- Filtri disponibili:
  - `mb_gt_should_output` (bool) disattiva l'output su richieste specifiche;
  - `mb_gt_lang` (string) forza la lingua;
  - `mb_gt_widget_css` (string) CSS inserito nel banner;
  - `mb_gt_policy_link_map` (array) indirizzi delle policy nel banner;
  - `mb_gt_expected_gtag_ids` (array) gtag voluti fuori da GTM.
