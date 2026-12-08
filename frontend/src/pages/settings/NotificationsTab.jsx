import { saveNotifications } from '../../api/charity'
import SaveBar from '../../components/ui/SaveBar'
import useForm from '../../hooks/useForm'

export default function NotificationsTab({ settings }) {
  const f = useForm(settings.notifications, saveNotifications, 'Notification settings updated.')

  function toggle(id, is_subscribed) {
    f.setForm(f.form.map((item) => (item.notification_id === id ? { ...item, is_subscribed } : item)))
  }

  return (
    <form onSubmit={f.submit}>
      <div className="card p-4">
        <div className="pg-tiny pb-3 border-bottom">Notifications</div>
        <ul className="list-group list-group-flush border-bottom">
          {f.form.map((item) => (
            <li className="list-group-item d-flex justify-content-between align-items-center py-3" key={item.notification_id}>
              <label htmlFor={`notification-${item.notification_id}`}>{item.notification_name}</label>
              <div className="form-check form-switch fs-4 mb-0">
                <input
                  id={`notification-${item.notification_id}`}
                  type="checkbox"
                  className="form-check-input"
                  checked={item.is_subscribed}
                  onChange={(e) => toggle(item.notification_id, e.target.checked)}
                />
              </div>
            </li>
          ))}
        </ul>
      </div>

      <SaveBar {...f} />
    </form>
  )
}
