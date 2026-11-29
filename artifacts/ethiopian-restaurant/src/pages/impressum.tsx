import { Helmet } from "react-helmet-async";

export default function ImpressumPage() {
  return (
    <>
      <Helmet>
        <title>Impressum — Café Melody Bistro Bonn</title>
        <meta name="description" content="Impressum des Café Melody Bistro Bonn, Werftstraße 5-7, 53117 Bonn-Graurheindorf." />
        <meta name="robots" content="noindex, follow" />
        <link rel="canonical" href="https://cafe-melody-bonn.de/impressum" />
      </Helmet>

      <header className="py-16 text-white" style={{ background: "linear-gradient(135deg, var(--cafe-brown-dark) 0%, var(--cafe-brown) 100%)" }}>
        <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
          <h1 className="font-serif text-4xl font-bold">Impressum</h1>
          <p className="text-amber-200/80 mt-2">Angaben gemäß § 5 DDG</p>
        </div>
      </header>

      <main className="py-12 bg-background">
        <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="prose prose-sm max-w-none space-y-8">

            <section className="bg-card border border-border rounded-2xl p-6">
              <h2 className="font-serif text-xl font-bold mb-4">Angaben gemäß § 5 DDG</h2>
              <address className="not-italic text-muted-foreground leading-relaxed">
                <strong className="text-foreground">Zema Abraham · Café Melody Bistro</strong><br />
                Werftstraße 5-7<br />
                53117 Bonn<br />
                Deutschland
              </address>
            </section>

            <section className="bg-card border border-border rounded-2xl p-6">
              <h2 className="font-serif text-xl font-bold mb-4">Kontakt</h2>
              <div className="space-y-2 text-muted-foreground">
                <p>Telefon: <a href="tel:+491709384822" className="text-foreground hover:underline">+49 170 9384822</a></p>
                <p>E-Mail: <a href="mailto:hallo@cafe-melody-bonn.de" className="text-foreground hover:underline">hallo@cafe-melody-bonn.de</a></p>
              </div>
            </section>

            <section className="bg-card border border-border rounded-2xl p-6">
              <h2 className="font-serif text-xl font-bold mb-4">Verbraucherstreitbeilegung / Universalschlichtungsstelle</h2>
              <p className="text-muted-foreground leading-relaxed">
                Wir sind nicht bereit oder verpflichtet, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen.
              </p>
            </section>

            <section className="bg-card border border-border rounded-2xl p-6">
              <h2 className="font-serif text-xl font-bold mb-4">Haftung für Links</h2>
              <p className="text-muted-foreground leading-relaxed">
                Unser Angebot enthält Links zu externen Websites Dritter, auf deren Inhalte wir keinen Einfluss haben. Deshalb können wir für diese fremden Inhalte auch keine Gewähr übernehmen. Für die Inhalte der verlinkten Seiten ist stets der jeweilige Anbieter oder Betreiber der Seiten verantwortlich.
              </p>
            </section>

            <section className="bg-card border border-border rounded-2xl p-6">
              <h2 className="font-serif text-xl font-bold mb-4">Urheberrecht</h2>
              <p className="text-muted-foreground leading-relaxed">
                Die durch die Seitenbetreiber erstellten Inhalte und Werke auf diesen Seiten unterliegen dem deutschen Urheberrecht. Die Vervielfältigung, Bearbeitung, Verbreitung und jede Art der Verwertung außerhalb der Grenzen des Urheberrechtes bedürfen der schriftlichen Zustimmung des jeweiligen Autors bzw. Erstellers. Downloads und Kopien dieser Seite sind nur für den privaten, nicht kommerziellen Gebrauch gestattet.
              </p>
            </section>

          </div>
        </div>
      </main>
    </>
  );
}
