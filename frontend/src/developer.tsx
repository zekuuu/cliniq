import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import { DeveloperConsole } from './features/developer-console/DeveloperConsole'

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <DeveloperConsole />
  </StrictMode>,
)
