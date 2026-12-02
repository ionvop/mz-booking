import { useEffect, useMemo, useState, type FormEvent } from 'react'
import { createProduct, deleteProduct, getPosSales, getProducts, reversePosSale, submitPosSale, updateProduct, type ApiPosSale, type ApiProduct } from '../api'
import { getTodayISO, parseUtcTimestamp } from '../date'

type Cart = Record<string, number>
type ProductDraft = { name: string; category: string; price: string }
const emptyDraft: ProductDraft = { name: '', category: '', price: '' }
const sortProducts = (list: ApiProduct[]) => [...list].sort((a, b) => a.category.localeCompare(b.category) || a.name.localeCompare(b.name))

function PointOfSale({ isAdmin }: { isAdmin: boolean }) {
  const [products, setProducts] = useState<ApiProduct[]>([])
  const [cart, setCart] = useState<Cart>({})
  const [paymentMethod, setPaymentMethod] = useState('Cash')
  const [customer, setCustomer] = useState('')
  const [notice, setNotice] = useState('')
  const [isManaging, setIsManaging] = useState(false)
  const [draft, setDraft] = useState<ProductDraft>(emptyDraft)
  const [editingId, setEditingId] = useState<string | null>(null)
  const [editDraft, setEditDraft] = useState<ProductDraft>(emptyDraft)
  const [pickedDate, setPickedDate] = useState(getTodayISO)
  const [sales, setSales] = useState<ApiPosSale[]>([])
  const [salesNotice, setSalesNotice] = useState('')
  const activeProducts = useMemo(() => products.filter((product) => product.active), [products])
  const items = products.filter((product) => cart[product.id])
  const total = useMemo(() => items.reduce((sum, product) => sum + product.price * cart[product.id], 0), [cart, items])

  useEffect(() => {
    void getProducts().then((loaded) => setProducts(sortProducts(loaded))).catch((error: unknown) => setNotice(error instanceof Error ? error.message : 'Could not load items.'))
  }, [])

  useEffect(() => {
    setSalesNotice('Loading transactions...')
    const timezoneOffset = new Date(`${pickedDate}T12:00:00`).getTimezoneOffset()
    void getPosSales(pickedDate, timezoneOffset)
      .then((loaded) => { setSales(loaded); setSalesNotice('') })
      .catch((error: unknown) => setSalesNotice(error instanceof Error ? error.message : 'Could not load transactions.'))
  }, [pickedDate])

  const addToCart = (id: string) => setCart((current) => ({ ...current, [id]: (current[id] ?? 0) + 1 }))
  const changeQuantity = (id: string, amount: number) => setCart((current) => {
    const quantity = (current[id] ?? 0) + amount
    if (quantity <= 0) { const next = { ...current }; delete next[id]; return next }
    return { ...current, [id]: quantity }
  })
  const completeSale = async () => {
    if (!items.length) { setNotice('Add at least one item to the sale.'); return }
    setNotice('Saving sale...')
    try {
      const sale = await submitPosSale({
        customer: customer.trim() || undefined,
        paymentMethod,
        items: items.map((product) => ({ id: product.id, quantity: cart[product.id] })),
      })
      const savedTotal = sale.total ?? total
      setNotice(`Sale completed${customer.trim() ? ` for ${customer.trim()}` : ''}: ₱${savedTotal.toLocaleString()} via ${paymentMethod}.`)
      setCart({})
      setCustomer('')
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Could not save the sale.')
    }
  }

  const addProduct = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!draft.name.trim() || !draft.category.trim() || draft.price === '') {
      setNotice('Enter a name, category, and price for the new item.')
      return
    }
    try {
      const saved = await createProduct({ name: draft.name.trim(), category: draft.category.trim(), price: Number(draft.price) })
      setProducts((current) => sortProducts([...current, saved]))
      setDraft(emptyDraft)
      setNotice(`Added ${saved.name}.`)
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Could not add the item.')
    }
  }
  const startEdit = (product: ApiProduct) => {
    setEditingId(product.id)
    setEditDraft({ name: product.name, category: product.category, price: String(product.price) })
  }
  const cancelEdit = () => {
    setEditingId(null)
    setEditDraft(emptyDraft)
  }
  const saveEdit = async (id: string) => {
    if (!editDraft.name.trim() || !editDraft.category.trim() || editDraft.price === '') {
      setNotice('Enter a name, category, and price for the item.')
      return
    }
    try {
      const saved = await updateProduct(id, { name: editDraft.name.trim(), category: editDraft.category.trim(), price: Number(editDraft.price) })
      setProducts((current) => sortProducts(current.map((product) => product.id === id ? saved : product)))
      cancelEdit()
      setNotice(`Saved ${saved.name}.`)
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Could not save the item.')
    }
  }
  const toggleActive = async (product: ApiProduct) => {
    try {
      const saved = await updateProduct(product.id, { active: !product.active })
      setProducts((current) => current.map((item) => item.id === product.id ? saved : item))
      if (!saved.active) setCart((current) => { const next = { ...current }; delete next[product.id]; return next })
      setNotice(`${saved.name} is now ${saved.active ? 'available' : 'hidden'}.`)
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Could not update the item.')
    }
  }
  const removeProduct = async (product: ApiProduct) => {
    try {
      await deleteProduct(product.id)
      setProducts((current) => current.filter((item) => item.id !== product.id))
      setCart((current) => { const next = { ...current }; delete next[product.id]; return next })
      if (editingId === product.id) cancelEdit()
      setNotice(`Deleted ${product.name}.`)
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Could not delete the item.')
    }
  }
  const reverseSale = async (id: string) => {
    try {
      await reversePosSale(id)
      setSales((current) => current.filter((sale) => sale.id !== id))
      setSalesNotice(`Sale #${id} reversed.`)
    } catch (error) {
      setSalesNotice(error instanceof Error ? error.message : 'Could not reverse the sale.')
    }
  }

  return <section className="pos-panel admin-panel">
    <div className="admin-panel-heading"><div><p className="eyebrow">IN-STORE SALES</p><h2>Point of sale</h2></div><div className="pos-heading-actions"><span className="admin-badge">{isAdmin ? 'ADMIN' : 'STAFF'}</span>{isAdmin && <button className="text-button" onClick={() => setIsManaging((current) => !current)} aria-expanded={isManaging}>{isManaging ? 'Hide items' : 'Manage items'}</button>}</div></div>
    <div className="pos-layout"><div><label className="pos-search-label" htmlFor="pos-customer">CUSTOMER NAME (OPTIONAL)</label><input className="pos-customer" id="pos-customer" value={customer} onChange={(event) => setCustomer(event.target.value)} placeholder="Walk-in customer" /><div className="pos-products">{activeProducts.map((product) => <button className="pos-product" key={product.id} onClick={() => addToCart(product.id)}><span><strong>{product.name}</strong><small>{product.category}</small></span><b>₱{product.price}</b></button>)}{activeProducts.length === 0 && <p className="admin-empty">No items available.</p>}</div></div><div className="pos-cart"><h3>Current sale</h3>{items.length ? items.map((product) => <div className="pos-cart-row" key={product.id}><span>{product.name}<small>₱{product.price} each</small></span><div><button onClick={() => changeQuantity(product.id, -1)} aria-label={`Remove one ${product.name}`}>−</button><b>{cart[product.id]}</b><button onClick={() => changeQuantity(product.id, 1)} aria-label={`Add one ${product.name}`}>+</button></div></div>) : <p className="admin-empty">No items added yet.</p>}<div className="pos-total"><span>Total</span><strong>₱{total.toLocaleString()}</strong></div><label className="pos-payment-label" htmlFor="pos-payment">PAYMENT METHOD</label><select id="pos-payment" value={paymentMethod} onChange={(event) => setPaymentMethod(event.target.value)}><option>Cash</option><option>GCash</option><option>Card</option></select><button className="primary-button pos-complete" onClick={completeSale}>Complete sale <span>→</span></button>{notice && <div className="success-note">{notice}</div>}</div></div>
    <div className="pos-transactions">
      <div className="admin-panel-heading"><div><p className="eyebrow">SALES HISTORY</p><h2>Transactions</h2></div><div><label className="pos-search-label" htmlFor="pos-transaction-date">PICKED DATE</label><input className="pos-customer" id="pos-transaction-date" type="date" value={pickedDate} onChange={(event) => setPickedDate(event.target.value)} /></div></div>
      <div className="pos-transactions-table">
        <div className={isAdmin ? 'pos-transactions-head with-action' : 'pos-transactions-head'}><span>Time</span><span>Sale ID</span><span>Customer</span><span>Payment</span><span>Items</span><span>Total</span>{isAdmin && <span>Action</span>}</div>
        {sales.map((sale) => <div className={isAdmin ? 'pos-transaction-row with-action' : 'pos-transaction-row'} key={sale.id}><span>{parseUtcTimestamp(sale.createdAt)?.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) ?? '—'}</span><span>#{sale.id}</span><span>{sale.customer || 'Walk-in'}</span><span>{sale.paymentMethod}</span><span>{sale.items?.length ?? 0}</span><strong>₱{sale.amount.toLocaleString()}</strong>{isAdmin && <button className="reject-button" onClick={() => void reverseSale(sale.id)}>Reverse</button>}</div>)}
        {sales.length === 0 && !salesNotice && <p className="admin-empty">No transactions for this date.</p>}
      </div>
      {salesNotice && <div className="success-note">{salesNotice}</div>}
    </div>
    {isAdmin && isManaging && <div className="pos-manage"><div className="pos-manage-head"><span>Item</span><span>Category</span><span>Price</span><span>Status</span><span>Actions</span></div>{products.map((product) => editingId === product.id ? <div className="pos-manage-row editing" key={product.id}><input value={editDraft.name} onChange={(event) => setEditDraft((current) => ({ ...current, name: event.target.value }))} aria-label={`Name for ${product.name}`} /><input value={editDraft.category} onChange={(event) => setEditDraft((current) => ({ ...current, category: event.target.value }))} aria-label={`Category for ${product.name}`} /><input type="number" min="0" step="0.01" value={editDraft.price} onChange={(event) => setEditDraft((current) => ({ ...current, price: event.target.value }))} aria-label={`Price for ${product.name}`} /><span className={`status-badge ${product.active ? 'confirmed' : 'blocked'}`}>{product.active ? 'Available' : 'Hidden'}</span><div className="pos-manage-actions"><button className="confirm-button" onClick={() => void saveEdit(product.id)}>Save</button><button className="text-button" onClick={cancelEdit}>Cancel</button></div></div> : <div className="pos-manage-row" key={product.id}><strong>{product.name}<small>{product.id}</small></strong><span>{product.category}</span><span>₱{product.price}</span><span className={`status-badge ${product.active ? 'confirmed' : 'blocked'}`}>{product.active ? 'Available' : 'Hidden'}</span><div className="pos-manage-actions"><button className="text-button" onClick={() => startEdit(product)}>Edit</button><button className="text-button" onClick={() => void toggleActive(product)}>{product.active ? 'Hide' : 'Show'}</button><button className="reject-button" onClick={() => void removeProduct(product)}>Delete</button></div></div>)}{products.length === 0 && <p className="admin-empty">No items yet. Add one below.</p>}<form className="pos-manage-add" onSubmit={(event) => void addProduct(event)}><input value={draft.name} onChange={(event) => setDraft((current) => ({ ...current, name: event.target.value }))} placeholder="Item name" aria-label="New item name" /><input value={draft.category} onChange={(event) => setDraft((current) => ({ ...current, category: event.target.value }))} placeholder="Category" aria-label="New item category" /><input type="number" min="0" step="0.01" value={draft.price} onChange={(event) => setDraft((current) => ({ ...current, price: event.target.value }))} placeholder="Price" aria-label="New item price" /><button className="primary-button" type="submit">Add item</button></form></div>}
  </section>
}

export default PointOfSale