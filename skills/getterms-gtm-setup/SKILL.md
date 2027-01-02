---
name: getterms-gtm-setup
description: Procedura per installare GetTerms, il plugin mB GetTerms Consent e il template GTM mB su un sito WordPress (nuova installazione o migrazione da un altro CMP), con i controlli obbligatori per non dimenticare nulla. Usala ogni volta che si configura GetTerms, il cookie banner o il tracciamento GTM di un sito.
---

# Setup GetTerms + GTM (procedura mB)

Riferimento tecnico completo: `gtm-templates/LEGGIMI.md` di questo repository. Leggilo all'inizio: questa skill è la sequenza di lavoro, il LEGGIMI contiene i dettagli.

Regola generale: sui siti dei clienti prima **analisi in sola lettura**, poi **ok esplicito** del responsabile del progetto, poi le modifiche. Nessuna modifica irreversibile (cancellazioni, pubblicazioni, invio di form o ordini reali) senza ok.

## 0. Strumenti
- Prima di dichiarare che un accesso (WordPress, GTM, GetTerms) non è disponibile, **provalo** con una lettura.
- GTM via API: modifiche a blocchi (cancellazioni / cartelle e variabili / trigger / tag). Se una chiamata va in timeout, verifica con una lettura prima di ripeterla: spesso è già stata applicata.
- Nei nomi dei tag GTM non usare `:`.

## 1. Analisi (solo lettura)
1. **Tipo di sito (obbligatorio, da fare per primo)**:
   - WooCommerce o altro e-commerce attivo, con prodotti pubblicati e checkout raggiungibile → **e-commerce**;
   - altrimenti → **sito vetrina**.
   Decide demo GetTerms, template GTM e uso di GTM4WP. Se si sbaglia, il sito resta senza tracciamento e-commerce senza che nessuno se ne accorga.
2. **Metodi di pagamento e spedizione reali**: guardali nel checkout del sito, non solo nelle impostazioni (gateway come Stripe, Klarna, PayPal possono non risultare dall'elenco lato amministrazione). Servono per Privacy e Termini.
3. Plugin e tema, CMP attuale, **dove viene inserito GTM** (tema, plugin, CMP), container e versione pubblicata.
4. Pagine legali esistenti, menu, lingue del sito.
5. Form (Gravity Forms): ID, campo consenso e **tipo di conferma di ogni form** (*Testo*, *Pagina*, *Reindirizzamento*).
6. Dati aziendali (ragione sociale, P.IVA, REA, sede legale, PEC): da fonti ufficiali o dal cliente, da confermare prima di pubblicarli.
7. ID GTM e GA4: se non sono presenti, chiederli insieme all'account da cui sono accessibili.

## 2. GetTerms
1. Duplica la demo giusta: **XXX-DEMO SITO WEB** (vetrina) o **XXX-DEMO ECOMMERCE**. Inserisci nome, sede, **URL reale** (non si cambia dopo) e lingua.
2. *Company Details*: nome commerciale, nome visualizzato secondo la convenzione dell'account, ragione sociale.
3. Sostituisci tutti i segnaposto `XXX` e `xxx-` in ogni policy. Termini: responsabilità minima **100 €**, risoluzione informale **30 giorni**.
4. **Cookie Policy, primo blocco (obbligatorio)**: la duplicazione della demo **non copia** i contenuti personalizzati. In *Custom Content* → *Header Information* sostituisci gli ultimi due paragrafi con quelli della demo, **in ogni lingua** (cercare `XXX` non basta: il testo generico non contiene segnaposto e passa inosservato). Il testo generico dice che la policy non copre i cookie di terze parti e rimanda solo alle impostazioni del browser; quello corretto rimanda al banner e al pannello preferenze. Vale per qualsiasi sezione personalizzata nella demo: quelle modificate sono contrassegnate *Edited*.
5. Servizi di terze parti: togli quelli non usati (newsletter, Meta, Google Ads, corrieri…) e aggiungi quelli reali (hosting, antispam, gateway di pagamento, pixel pubblicitari).
6. Sito vetrina: elimina *Acceptable Use*. E-commerce: adatta Termini e Politica di reso al caso reale (es. alimenti deperibili → recesso escluso ai sensi dell'art. 59, lett. d, del Codice del Consumo, con procedura per prodotti danneggiati o non conformi).
7. *Appearance*: colori del brand (banner *Card* in basso a sinistra). Salva **Configuration** e **Content**; in *Content* imposta l'URL della Cookie Policy del sito.
8. Verifica il widget pubblicato (`https://gettermscmp.com/cookie-consent/widget/{uuid}/it?auto=true`): rifiuto in un clic, blocco degli script, colori e link corretti.

## 3. GTM
1. Area di lavoro nuova, **non pubblicata**. Attiva le variabili integrate **Click** (Element, ID, Classes, Target, Text, URL) prima di applicare il template.
2. Template: **mB-GTM-Template-SitoWeb.json** o **mB-GTM-Template-Ecommerce.json**.
3. Configura solo la cartella `01 ⚙️ Configurazione`: GA4, ID ed eventi dei form, Ads e Meta (`-` se non usati).
4. Form con conferma *Pagina* o *Reindirizzamento*: nella conferma imposta la query string `mb_form={form_id}`. Se il sito usa un parametro diverso, adatta il tracciamento alla pagina di ringraziamento. **Mai** un rilevatore del messaggio di conferma su form che reindirizzano: non scatta.
5. **E-commerce**: attiva **GTM4WP** con l'inserimento del codice GTM **disattivato** (il container lo carica il plugin mB: due inserimenti = container doppio) e l'integrazione WooCommerce con gli eventi GA4 attiva. Nel plugin mB attiva il completamento delle liste prodotti se il tema usa griglie proprie.
   - Se è attivo **Facebook for WooCommerce** (Meta for WooCommerce): nel plugin mB, scheda GTM, accendi «Trattieni gli eventi Meta fino al consenso Marketing», togli dal tema eventuale codice sul filtro `facebook_signals_held` e classifica `wc_facebook_signals_state` come essenziale. Verifica con un visitatore pulito che prima del consenso `FacebookSignals._held` sia `true`. Il pixel Meta va inserito una volta sola: o da questo plugin o da GTM, non da entrambi.
6. **Pixel di altre piattaforme** (OpenAI Ads, TikTok, LinkedIn…): solo con consenso pubblicità (`ad_storage`, `ad_user_data`, `ad_personalization`), al massimo una conversione per invio, e da aggiungere in Privacy (servizi pubblicitari) e in Cookie Management (categoria Advertising).
7. Attiva **Panoramica del consenso** (Amministrazione → Impostazioni contenitore).
8. Consent Mode: i tag Google restano in modalità **avanzata** salvo diversa decisione del responsabile del progetto.

## 4. Sito (dopo l'ok)
1. Copia di sicurezza di ciò che si modifica (in un file il cui nome non contenga `cmplz`).
2. Installa mB GetTerms Consent dall'ultima release; configura token, lingua, GTM, pulsante preferenze, pagine delle policy, elenco cookie e aspetto (vedi *Cosa può fare il plugin*). Attiva sul sito solo quando GTM è pronto e il vecchio CMP è disattivato.
3. Pagine: Privacy e Cookie con `[mb_getterms_policy type="privacy"]` e `[mb_getterms_policy type="cookie"]`. **I Termini vanno sempre nella pagina Note legali**, sotto i dati aziendali (`[mb_getterms_policy type="terms"]`). Le Condizioni di vendita proprie del cliente le scrive il cliente: non sostituirle con i Termini GetTerms.
4. Consenso nei form: «Confermo di aver letto l'informativa sulla privacy e autorizzo il trattamento dei miei dati personali, nel rispetto della normativa vigente, per dare seguito alla mia richiesta.», con «informativa sulla privacy» linkata alla pagina privacy in una nuova scheda.
5. Migrazione da Complianz: segui la sezione dedicata del LEGGIMI (vecchio CMP disattivato → plugin attivo e GTM pubblicato subito → pulizia solo dopo verifica e ok).
6. Svuota tutte le cache.

### Cosa può fare il plugin (dalla 1.6.0): usa le opzioni prima di scrivere codice
Riferimento completo: `README.md`. Scrivi CSS o PHP nel tema figlio solo per ciò che qui manca.
- **Pulsante preferenze** (Aspetto): stile, forma, colori, misure, angolo dello schermo (alto/basso, sinistra/destra), distanze, solo in home, nascosto su telefono (solo se nella pagina c'è il link `#preferenze-cookie`).
- **Posizione del banner** (Aspetto): alto/basso, sinistra/centro/destra, distanze; valori separati per desktop, tablet e telefono. Vuoto = eredita.
- **Posizione diversa in alcune pagine**: home e/o pagine scelte. Usala se il banner copre foto o titolo dell'apertura.
- **Banner compatto**: larghezza massima, spazio interno, altezza dei pulsanti, pulsanti su una riga, angoli. Accetta e Rifiuta restano sempre uguali per dimensione ed evidenza.
- **Barre fisse del tema**: imposta `--mb-gt-offset-bottom` (o `--mb-gt-offset-top`) nel CSS del tema; pulsante e banner si spostano da soli.
- **Testi legali** (Policy): carattere e titoli del tema (acceso di default), dimensioni H1–H4, «Nascondi il titolo della policy» per evitare il doppio titolo in Privacy e Cookie Policy, `titolo="si|no"` nello shortcode per i casi singoli.
- **Ultima risorsa**: filtro `mb_gt_widget_css` (il banner è in uno Shadow DOM, il CSS del sito non lo raggiunge).
- **Siti già attivi**: non cambiare classi, ID, shortcode o nomi delle opzioni. Togli il vecchio codice del tema figlio solo dopo aver impostato l'opzione equivalente e verificato desktop e telefono.

## 5. Verifica
- Banner presente una sola volta con Preferenze, Rifiuta tutto e Accetta; GTM caricato una sola volta.
- Banner e pulsante preferenze, su desktop e telefono: non coprono titolo, pulsanti fissi, chat o accessibilità; nelle pagine legali niente doppio titolo e carattere del sito.
- Consenso iniziale *denied* (tranne security), dopo «Accetta» *granted*, e richieste GA4 con l'ID corretto.
- Cookie Policy pubblicata, in ogni lingua: il primo blocco cita il banner dei cookie e **non** contiene la frase generica «non contempla i loro cookie».
- Pagine legali senza segnaposto né shortcode visibili; form con il nuovo testo di consenso; menu aggiornati.
- E-commerce: nel dataLayer `view_item_list`, `view_item`, `add_to_cart`, `view_cart`, `begin_checkout`; `purchase` solo con un ordine di test autorizzato.
- Test che generano dati reali (form inviati, ordini, conversioni): solo con ok, e se un test ne genera uno va dichiarato.
- Scansione cookie GetTerms; disattiva i cookie dei vecchi CMP e classifica quelli non classificati (la cache del banner dura qualche minuto).

## 6. Chiusura
- **Promemoria obbligatorio, in evidenza e separato dagli altri punti**: «Panoramica del consenso» va attivata a mano in ogni contenitore (GTM → Amministrazione → Impostazioni contenitore), perché i connettori GTM in genere non hanno questo comando. Il lavoro non è chiuso finché il responsabile del progetto non conferma di averla attivata.
- Elimina copie di sicurezza e file temporanei dal server solo dopo l'ok.
- Disattiva gli strumenti di accesso remoto usati per il lavoro, se previsto.
- Nei repository pubblici solo indicazioni generiche: mai dati dei clienti, ID, token o credenziali.
