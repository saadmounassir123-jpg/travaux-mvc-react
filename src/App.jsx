import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import { useState, useEffect } from 'react'
import { api, getAuthToken } from './services/api'

import Home from './pages/Home'
import Login from './pages/Login'
import Register from './pages/Register'
import ClientDashboard from './pages/client/ClientDashboard'
import ReservationForm from './pages/client/ReservationForm'
import ReservationShow from './pages/client/ReservationShow'
import Profile from './pages/client/Profile'
import AdminDashboard from './pages/admin/AdminDashboard'
import Reservations from './pages/admin/Reservations'
import ReservationDetail from './pages/admin/ReservationDetail'
import Workers from './pages/admin/Workers'
import WorkerForm from './pages/admin/WorkerForm'
import Trades from './pages/admin/Trades'
import Clients from './pages/admin/Clients'
import Planning from './pages/admin/Planning'
import Absences from './pages/admin/Absences'
import Salaries from './pages/admin/Salaries'
import Ads from './pages/admin/Ads'
import WorkerPlanning from './pages/worker/WorkerPlanning'
import WorkerAbsences from './pages/worker/WorkerAbsences'
import WorkerSalaries from './pages/worker/WorkerSalaries'

function roleHome(role) {
  if (role === 'admin') return '/admin/dashboard'
  if (role === 'ouvrier') return '/worker/planning'
  return '/client/dashboard'
}

function ProtectedRoute({ user, authLoading, roles, children }) {
  if (authLoading) {
    return (
      <main className="wrap layout">
        <div className="card" style={{ textAlign: 'center', padding: '40px' }}>
          Vérification de votre session...
        </div>
      </main>
    )
  }

  if (!user) {
    return <Navigate to="/auth/login" replace />
  }

  if (roles && !roles.includes(user.role)) {
    return <Navigate to={roleHome(user.role)} replace />
  }

  return children
}

function App() {
  // Utilisateur connecté : null = non connecté, sinon { id, nom, email, role, ... }
  const [user, setUser] = useState(null)
  const [authLoading, setAuthLoading] = useState(true)

  useEffect(() => {
    let active = true
    async function restoreSession() {
      if (!getAuthToken()) {
        if (active) setAuthLoading(false)
        return
      }
      try {
        const res = await api.get('/auth/me')
        if (active && res?.data?.user) {
          setUser(res.data.user)
        }
      } catch {
        if (active) setUser(null)
      } finally {
        if (active) setAuthLoading(false)
      }
    }
    restoreSession()
    return () => { active = false }
  }, [])

  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<Home user={user} setUser={setUser} />} />
        <Route path="/auth/login" element={<Login user={user} setUser={setUser} />} />
        <Route path="/auth/register" element={<Register user={user} setUser={setUser} />} />

        {/* Pages client */}
        <Route
          path="/client/dashboard"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['client']}>
              <ClientDashboard user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/reservation/create"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['client']}>
              <ReservationForm user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/reservation/create/:tradeId"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['client']}>
              <ReservationForm user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/reservation/edit/:id"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['client']}>
              <ReservationForm user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/reservation/show/:id"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['client']}>
              <ReservationShow user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/client/profile"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['client']}>
              <Profile user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />

        {/* Pages admin */}
        <Route
          path="/admin/dashboard"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <AdminDashboard user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/reservations"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <Reservations user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/reservation/:id"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <ReservationDetail user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/workers"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <Workers user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/worker_form"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <WorkerForm user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/worker_form/:id"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <WorkerForm user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/trades"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <Trades user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/clients"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <Clients user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/planning"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <Planning user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/absence"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <Absences user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/salary"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <Salaries user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/ad"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['admin']}>
              <Ads user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />

        {/* Pages ouvrier */}
        <Route
          path="/worker/planning"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['ouvrier']}>
              <WorkerPlanning user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/worker/absences"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['ouvrier']}>
              <WorkerAbsences user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/worker/salaries"
          element={
            <ProtectedRoute user={user} authLoading={authLoading} roles={['ouvrier']}>
              <WorkerSalaries user={user} setUser={setUser} />
            </ProtectedRoute>
          }
        />

        {/* Redirection si page inconnue */}
        <Route path="*" element={<Navigate to="/" />} />
      </Routes>
    </BrowserRouter>
  )
}

export default App
