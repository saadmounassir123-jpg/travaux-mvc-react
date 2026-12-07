import { useState, useEffect } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import { api } from '../../services/api'

function Profile({ user, setUser }) {
  const [form, setForm] = useState({
    nom: user?.nom ?? '',
    email: user?.email ?? '',
    telephone: user?.telephone ?? '',
    adresse: user?.adresse ?? '',
    password: '',
  })
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  useEffect(() => {
    if (user) {
      setForm(prev => ({
        ...prev,
        nom: user.nom ?? '',
        email: user.email ?? '',
        telephone: user.telephone ?? '',
        adresse: user.adresse ?? '',
      }))
    }
  }, [user])

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    setSuccess('')
    setLoading(true)
    try {
      const res = await api.put('/auth/profile', {
        nom: form.nom,
        telephone: form.telephone,
        adresse: form.adresse,
        password: form.password,
      })
      setUser(res.data.user)
      setForm(prev => ({ ...prev, password: '' }))
      setSuccess(res.message || 'Profil mis à jour avec succès.')
    } catch (err) {
      setError(err.message || 'Erreur lors de la mise à jour du profil.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <div className="card narrow">
            <h1>Mon profil</h1>
            {error && <div className="flash err">{error}</div>}
            {success && <div className="flash ok">{success}</div>}
            <form onSubmit={handleSubmit}>
              <div className="row"><label>Nom</label><input type="text" name="nom" value={form.nom} onChange={handleChange} required /></div>
              <div className="row"><label>Email (non modifiable)</label><input type="email" value={form.email} disabled /></div>
              <div className="row"><label>Téléphone</label><input type="text" name="telephone" value={form.telephone} onChange={handleChange} /></div>
              <div className="row"><label>Adresse</label><input type="text" name="adresse" value={form.adresse} onChange={handleChange} /></div>
              <div className="row"><label>Nouveau mot de passe (laisser vide pour ne pas changer)</label><input type="password" name="password" value={form.password} onChange={handleChange} minLength={6} /></div>
              <button className="btn" type="submit" disabled={loading}>
                {loading ? 'Enregistrement...' : 'Enregistrer'}
              </button>
            </form>
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default Profile
