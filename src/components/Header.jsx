import { useState, useEffect } from 'react'
import { Link, useNavigate, useLocation } from 'react-router-dom'
import { api, clearAuthToken } from '../services/api'

function Header({ user, setUser }) {
  const [navOpen, setNavOpen] = useState(false)
  const [scrolled, setScrolled] = useState(false)
  const navigate = useNavigate()
  const location = useLocation()

  // Effet de scroll pour le header
  useEffect(() => {
    const handleScroll = () => setScrolled(window.scrollY > 20)
    window.addEventListener('scroll', handleScroll, { passive: true })
    return () => window.removeEventListener('scroll', handleScroll)
  }, [])

  // Ferme le menu mobile au changement de route
  useEffect(() => setNavOpen(false), [location])

  async function handleLogout() {
    try {
      await api.post('/auth/logout')
    } catch {
      // On réinitialise la session côté client même si la requête échoue
    } finally {
      clearAuthToken()
      setUser(null)
      navigate('/')
    }
  }

  return (
    <header className="top" style={scrolled ? { background: 'rgba(6,13,26,.92)' } : {}}>
      <div className="wrap bar">

        {/* ── Logo ── */}
        <Link className="logo" to="/">
          <img src="/img/logo.svg" alt="LocaOuvriers" />
          <span>LOCA<span className="logo-accent">OUVRIERS</span></span>
        </Link>

        {/* ── Burger mobile ── */}
        <button
          className="burger"
          onClick={() => setNavOpen(!navOpen)}
          aria-label="Menu"
          aria-expanded={navOpen}
        >
          {navOpen ? '✕' : '☰'}
        </button>

        {/* ── Navigation ── */}
        <nav className={navOpen ? 'open' : ''}>

          {/* Client */}
          {user?.role === 'client' && (
            <>
              <Link to="/client/dashboard">
                <span style={{ marginRight: 6 }}>📋</span>Mes réservations
              </Link>
              <Link to="/reservation/create">
                <span style={{ marginRight: 6 }}>➕</span>Réserver
              </Link>
              <Link to="/client/profile">
                <span style={{ marginRight: 6 }}>👤</span>Profil
              </Link>
            </>
          )}

          {/* Ouvrier */}
          {user?.role === 'ouvrier' && (
            <>
              <Link to="/worker/planning">
                <span style={{ marginRight: 6 }}>📅</span>Planning
              </Link>
              <Link to="/worker/absences">
                <span style={{ marginRight: 6 }}>🏥</span>Absences
              </Link>
              <Link to="/worker/salaries">
                <span style={{ marginRight: 6 }}>💰</span>Salaires
              </Link>
            </>
          )}

          {/* Admin */}
          {user?.role === 'admin' && (
            <>
              <Link to="/admin/dashboard">
                <span style={{ marginRight: 6 }}>🏠</span>Tableau de bord
              </Link>
              <Link to="/admin/reservations">Réservations</Link>
              <Link to="/admin/planning">Planning</Link>
              <Link to="/admin/workers">Ouvriers</Link>
              <Link to="/admin/trades">Métiers</Link>
              <Link to="/absence">Absences</Link>
              <Link to="/salary">Salaires</Link>
              <Link to="/admin/clients">Clients</Link>
              <Link to="/ad">Publicités</Link>
            </>
          )}

          {/* Auth buttons */}
          {user ? (
            <button
              className="out"
              onClick={handleLogout}
              style={{ cursor: 'pointer', fontFamily: 'inherit' }}
            >
              👋 Déconnexion ({user.nom})
            </button>
          ) : (
            <>
              <Link to="/auth/login">Connexion</Link>
              <Link className="btn-sm" to="/auth/register">
                🚀 Inscription gratuite
              </Link>
            </>
          )}
        </nav>
      </div>
    </header>
  )
}

export default Header
