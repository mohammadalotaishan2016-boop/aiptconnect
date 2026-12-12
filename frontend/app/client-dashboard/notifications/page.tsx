'use client';

import ClientUpdatesFeed from '../../../src/components/ClientUpdatesFeed';
import { ClientPageAccess } from '../../../src/components/ClientPermissions';
import '../../client-reference.css';
import '../requirements/client-requirements.css';
import './client-updates.css';

export default function ClientNotificationsPage() {
  return <ClientPageAccess><ClientUpdatesFeed /></ClientPageAccess>;
}
