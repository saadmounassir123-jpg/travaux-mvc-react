import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'

// Salaire de base de l'ouvrier
const mockWorker = { salaire_mensuel: 4500 }

const moisNoms = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
  'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']

// Fiches de paie mockées
const mockSalaries = [
  { mois: 11, annee: 2026, salaire_base: 4500, jours_absence: 1, retenues: 150, salaire_net: 4350, statut: 'a_payer' },
  { mois: 10, annee: 2026, salaire_base: 4500, jours_absence: 0, retenues: 0, salaire_net: 4500, statut: 'paye' },
  { mois: 9, annee: 2026, salaire_base: 4500, jours_absence: 2, retenues: 300, salaire_net: 4200, statut: 'paye' },
]

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function WorkerSalaries({ user, setUser }) {
  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Mes salaires</h1>

          {/* Salaire de base affiché en haut */}
          <div className="card">
            <p>Salaire mensuel de base : <b>{money(mockWorker.salaire_mensuel)}</b></p>
          </div>

          {/* Tableau des fiches de paie */}
          <div className="card table-wrap">
            {mockSalaries.length === 0 ? <p>Aucune fiche de paie pour le moment.</p> : (
              <table>
                <thead>
                  <tr><th>Mois</th><th>Salaire de base</th><th>Jours d'absence</th><th>Retenues</th><th>Salaire net</th><th>Statut</th></tr>
                </thead>
                <tbody>
                  {mockSalaries.map((s, i) => (
                    <tr key={i}>
                      <td>{moisNoms[s.mois]} {s.annee}</td>
                      <td>{money(s.salaire_base)}</td>
                      <td>{s.jours_absence}</td>
                      <td>{money(s.retenues)}</td>
                      <td><b>{money(s.salaire_net)}</b></td>
                      <td><Badge statut={s.statut} /></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default WorkerSalaries
