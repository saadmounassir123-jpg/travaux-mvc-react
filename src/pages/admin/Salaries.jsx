import { useState } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'

const moisNoms = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']

const initialSalaries = [
  { id: 1, ouvrier: 'Hassan Benali', metier: 'Électricien', salaire_base: 4500, jours_absence: 1, retenues: 150, salaire_net: 4350, statut: 'a_payer' },
  { id: 2, ouvrier: 'Youssef Idrissi', metier: 'Plombier', salaire_base: 4000, jours_absence: 0, retenues: 0, salaire_net: 4000, statut: 'paye' },
  { id: 3, ouvrier: 'Omar Tahiri', metier: 'Électricien', salaire_base: 4200, jours_absence: 0, retenues: 0, salaire_net: 4200, statut: 'a_payer' },
]

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function Salaries({ user, setUser }) {
  const now = new Date()
  const [mois, setMois] = useState(now.getMonth() + 1)
  const [annee, setAnnee] = useState(now.getFullYear())
  const [salaries, setSalaries] = useState(initialSalaries)

  // Totaux calculés dynamiquement
  const totNet = salaries.reduce((acc, s) => acc + s.salaire_net, 0)
  const totRet = salaries.reduce((acc, s) => acc + s.retenues, 0)

  // Marque une fiche comme payée
  function markPaye(id) {
    if (window.confirm('Confirmer le paiement ?')) {
      setSalaries(salaries.map(s => s.id === id ? { ...s, statut: 'paye' } : s))
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Salaires mensuels</h1>

          {/* Sélecteur de période + bouton générer */}
          <div className="card" style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center' }}>
            <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
              <select style={{ maxWidth: '180px' }} value={mois} onChange={e => setMois(Number(e.target.value))}>
                {Array.from({ length: 12 }, (_, i) => i + 1).map(m => (
                  <option key={m} value={m}>{moisNoms[m]}</option>
                ))}
              </select>
              <input type="number" value={annee} onChange={e => setAnnee(Number(e.target.value))} style={{ maxWidth: '110px' }} />
              <button className="btn">Afficher</button>
            </div>
            <button className="btn green">Générer / recalculer les fiches</button>
          </div>

          {/* Totaux */}
          <div className="stats">
            <div className="stat"><b>{money(totNet)}</b>Total salaires nets</div>
            <div className="stat"><b>{money(totRet)}</b>Total retenues</div>
          </div>

          <div className="card table-wrap">
            <table>
              <thead>
                <tr><th>Ouvrier</th><th>Métier</th><th>Base</th><th>Jours d'absence</th><th>Retenues</th><th>Net</th><th>Statut</th><th></th></tr>
              </thead>
              <tbody>
                {salaries.map(s => (
                  <tr key={s.id}>
                    <td>{s.ouvrier}</td><td>{s.metier}</td><td>{money(s.salaire_base)}</td>
                    <td>{s.jours_absence}</td><td>{money(s.retenues)}</td>
                    <td><b>{money(s.salaire_net)}</b></td>
                    <td><Badge statut={s.statut} /></td>
                    <td>
                      {s.statut === 'a_payer' && (
                        <button className="btn small green" onClick={() => markPaye(s.id)}>Marquer payé</button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default Salaries
