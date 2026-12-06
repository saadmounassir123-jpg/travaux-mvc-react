import { useState } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'

// Infos de l'ouvrier connecté (mockées)
const mockWorker = { nom: 'Hassan Benali', metier: 'Électricien', specialites: 'Installations industrielles' }
const today = new Date().toISOString().split('T')[0]

const initialMissions = [
  {
    id: 1, date_mission: today,
    client_nom: 'Fatima Zahra', client_tel: '0612345678',
    adresse: '12 rue Mohammed V, Casablanca',
    description: 'Installation de prises électriques dans la cuisine.',
    statut: 'planifiee', remplace: false,
  },
  {
    id: 2, date_mission: '2026-11-20',
    client_nom: 'Ali Benali', client_tel: '0698765432',
    adresse: '5 avenue Hassan II, Rabat',
    description: 'Réparation du tableau électrique.',
    statut: 'planifiee', remplace: false,
  },
]

function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function WorkerPlanning({ user, setUser }) {
  const [missions, setMissions] = useState(initialMissions)

  // Démarre une mission (aujourd'hui seulement)
  function handleStart(id) {
    setMissions(missions.map(m => m.id === id ? { ...m, statut: 'en_cours' } : m))
  }

  // Termine une mission en cours
  function handleFinish(id) {
    if (window.confirm('Confirmer la fin de la mission ?')) {
      setMissions(missions.map(m => m.id === id ? { ...m, statut: 'terminee' } : m))
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Mon planning</h1>

          {/* Infos de l'ouvrier */}
          <div className="card">
            <p><b>{mockWorker.nom}</b> – {mockWorker.metier}{mockWorker.specialites ? ` (${mockWorker.specialites})` : ''}</p>
            <p className="muted">Vous ne choisissez ni les prix ni les clients : les missions vous sont affectées par l'administrateur.</p>
          </div>

          <div className="card table-wrap">
            {missions.length === 0 ? <p>Aucune mission pour le moment.</p> : (
              <table>
                <thead>
                  <tr><th>Date</th><th>Client</th><th>Adresse</th><th>Travail à faire</th><th>Statut</th><th>Pointage</th></tr>
                </thead>
                <tbody>
                  {missions.map(m => (
                    <tr key={m.id}>
                      <td>
                        {dateFr(m.date_mission)}
                        {m.date_mission === today && <b> (aujourd'hui)</b>}
                      </td>
                      <td>{m.client_nom}<br /><span className="muted">{m.client_tel}</span></td>
                      <td>{m.adresse}</td>
                      <td>{m.description}</td>
                      <td>
                        <Badge statut={m.statut} />
                        {m.remplace && <><br /><span className="muted">(mission de remplacement)</span></>}
                      </td>
                      <td>
                        {/* Bouton "Début" uniquement si la mission est aujourd'hui et planifiée */}
                        {m.date_mission === today && m.statut === 'planifiee' && (
                          <button className="btn small green" onClick={() => handleStart(m.id)}>Début de mission</button>
                        )}
                        {m.statut === 'en_cours' && (
                          <button className="btn small" onClick={() => handleFinish(m.id)}>Fin de mission</button>
                        )}
                      </td>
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

export default WorkerPlanning
