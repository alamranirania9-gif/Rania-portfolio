AL-QUR’ĀN AL-KARĪM — ATELIER 3 JAVASCRIPT
===========================================

CONTENU
- index.html : structure et contenu de l'application
- style.css  : design complet responsive (ordinateur, tablette, téléphone)
- quran.js   : API Quran.com, recherche, filtres, tri, sourate surprise et audio

LANCER L'APPLICATION
1. Décompressez quran-app-complet.zip.
2. Ouvrez le dossier quran-app-complet dans Visual Studio Code.
3. Installez l'extension Live Server si nécessaire.
4. Clic droit sur index.html > Open with Live Server.
5. Gardez une connexion Internet active : les sourates, récitateurs et audios
   sont chargés depuis l'API publique Quran.com.

DESIGN ET AFFICHAGE
- Interface sombre vert profond et doré.
- Barre latérale de navigation.
- Bannière d'accueil et citation.
- Cartes statistiques.
- Sélecteur de récitant.
- Recherche instantanée.
- Filtres Mecquoises / Médinoises.
- Tri par ordre, nombre de versets ou nom.
- Cartes de sourates avec nom arabe et bouton lecture.
- Lecteur audio fixe en bas de page.
- Mise en page adaptée aux écrans mobiles.

NOTIONS JAVASCRIPT DE L'ATELIER
fetch(), async/await, try/catch, response.ok, Promise.all(),
forEach(), map(), filter(), sort(), déstructuration, DOM et événements.

NOTE API
L'atelier précise que les propriétés de la réponse JSON peuvent évoluer.
Le code prévoit plusieurs noms possibles pour le nom du récitant et l'URL audio.
Si l'API renvoie une structure différente, inspectez les réponses JSON dans
les outils développeur du navigateur et adaptez quran.js.
