import { useState } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'

const initialWorkers = [
  { id: 1, nom: 'Hassan Benali', metier: 'Électricien', email: 'hassan@test.com', telephone: '0612345678', salaire_mensuel: 4500, statut: 'actif' },
  { id: 2, nom: 'Youssef Idrissi', metier: 'Plombier', email: 'youssef@test.com', telephone: '0698765432', salaire_mensuel: 4000, statut: 'actif' },
  { id: 3, nom: 'Rachid Tazi', metier: 'Jardinier', email: 'rachid@test.com', telephone: '0611223344', salaire_mensuel: 3200, statut: 'inactif' },
  { id: 4, nom: 'Omar Tahiri', metier: 'Électricien', email: 'omar@test.com', telephone: '0633445566', salaire_mensuel: 4200, statut: 'actif' },
]

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function Workers({ user, setUser }) {
  const [workers, setWorkers] = useState(initialWorkers)

  function deleteWorker(id) {
    if (window.confirm('Supprimer cet ouvrier ?')) {
      setWorkers(workers.filter(w => w.id !== id))
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Ouvriers de la société</h1>
          <p><Link className="btn" to="/admin/worker_form">+ Ajouter un ouvrier</Link></p>
          <div className="card table-wrap">
            <table>
              <thead>
                <tr><th>Nom</th><th>Métier</th><th>Email</th><th>Téléphone</th><th>Salaire mensuel</th><th>Statut</th><th></th></tr>
              </thead>
              <tbody>
                {workers.map(w => (
                  <tr key={w.id}>
                    <td>{w.nom}</td><td>{w.metier}</td><td>{w.email}</td><td>{w.telephone}</td>
                    <td>{money(w.salaire_mensuel)}</td><td><Badge statut={w.statut} /></td>
                    <td className="actions">
                      <Link className="btn small" to={`/admin/worker_form/${w.id}`}>Modifier</Link>
                      <button className="btn small red" onClick={() => deleteWorker(w.id)}>Supprimer</button>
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

export default Workers
