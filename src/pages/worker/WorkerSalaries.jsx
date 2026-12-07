import { useState, useEffect } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

const moisNoms = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
  'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function WorkerSalaries({ user, setUser }) {
  const [worker, setWorker] = useState(null)
  const [salaries, setSalaries] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    async function loadSalaries() {
      try {
        const res = await api.get('/worker/salaries')
        if (active) {
          setWorker(res.data.worker)
          setSalaries(res.data.salaries || [])
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadSalaries()
    return () => { active = false }
  }, [])

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Mes salaires</h1>

          {error && <div className="flash err">{error}</div>}

          {/* Salaire de base affiché en haut */}
          {worker && (
            <div className="card">
              <p>Salaire mensuel de base : <b>{money(worker.salaire_mensuel)}</b></p>
            </div>
          )}

          {/* Tableau des fiches de paie */}
          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement de vos fiches de paie...</p>
            ) : salaries.length === 0 ? (
              <p>Aucune fiche de paie pour le moment.</p>
            ) : (
              <table>
                <thead>
                  <tr><th>Mois</th><th>Salaire de base</th><th>Jours d'absence</th><th>Retenues</th><th>Salaire net</th><th>Statut</th></tr>
                </thead>
                <tbody>
                  {salaries.map((s, i) => (
                    <tr key={s.id || i}>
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
