{{--
    Noir et blanc des PDF : le style des états imprimés de ComptaFlow
    (en-tête encadré en trois cases, quadrillage noir, filigrane).
    À inclure dans le <head> ; le filigrane s'affiche avec <div class="filigrane">.
--}}
<style>
    .filigrane { display: none; }
    .mono-doc .filigrane { display: block; position: fixed; top: 36%; left: 0; width: 100%; text-align: center; font-size: 110px; font-weight: bold; color: #000; opacity: .06; transform: rotate(-28deg); z-index: -1000; letter-spacing: 6px; }
    .mono-doc header { border: 1px solid #000; }
    .mono-doc header .en-tete td { border-right: 1px solid #000; padding: 6px 8px !important; color: #000 !important; }
    .mono-doc header .en-tete td:last-child { border-right: 0; }
    .mono-doc header .en-tete td * { color: #000 !important; }
    .mono-doc header .filet { height: 0; margin: 0; background: none; border-top: 1px solid #000; border-radius: 0; }
    .mono-doc header .pied td { padding: 3px 8px !important; font-size: 7.5px; }
    .mono-doc header .titre span { color: #000 !important; }
</style>
