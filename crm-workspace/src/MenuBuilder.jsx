import React, { useState } from 'react'
import { DndContext, KeyboardSensor, MouseSensor, TouchSensor, closestCenter, useSensor, useSensors } from '@dnd-kit/core'
import { SortableContext, arrayMove, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable'
import { CSS } from '@dnd-kit/utilities'
import { ArrowDown, ArrowUp, CircleCheck, GripVertical, ListPlus, Pencil, Plus, Trash2, Utensils, X } from 'lucide-react'
import { CloseDialog, Dialog, Heading, Pill } from './ui.jsx'
import { money } from './crm.js'
import { dishError, moveDish } from './website.js'

const newId = () => crypto.randomUUID()
const blankDish = () => ({ id: newId(), name: '', price: '', description: '', allergens: '', available: true, groups: [] })

function SortableRow({ id, list, name, children }) {
  const { attributes, listeners, setActivatorNodeRef, setNodeRef, transform, transition, isDragging } = useSortable({ id, data: { list, name } })
  return <li ref={setNodeRef} className={isDragging ? 'sortable-row dragging' : 'sortable-row'} style={{ transform: CSS.Translate.toString(transform), transition }}>
    <button type="button" className="icon-button grip" ref={setActivatorNodeRef} {...attributes} {...listeners} title={'Drag ' + name} aria-label={'Drag ' + name}>
      <GripVertical size={18} />
    </button>
    {children}
  </li>
}

function MoveButtons({ name, index, count, onMove }) {
  return <div className="move-buttons">
    <button className="icon-button" title={'Move ' + name + ' up'} aria-label={'Move ' + name + ' up'} disabled={index === 0} onClick={() => onMove(-1)}><ArrowUp size={15} /></button>
    <button className="icon-button" title={'Move ' + name + ' down'} aria-label={'Move ' + name + ' down'} disabled={index === count - 1} onClick={() => onMove(1)}><ArrowDown size={15} /></button>
  </div>
}

function OptionGroups({ groups, setGroups }) {
  const changeGroup = (id, update) => setGroups(groups.map(group => group.id === id ? { ...group, ...update } : group))
  return <div className="option-groups">
    <div className="editor-row-head"><h3>Options and extras</h3><button className="button secondary" type="button" onClick={() => setGroups([...groups, { id: newId(), name: '', minimum: 0, maximum: 1, choices: [{ id: newId(), name: '', price: '0.00' }] }])}><Plus size={16} />Add group</button></div>
    {groups.map((group, groupIndex) => <fieldset key={group.id} className="option-group">
      <legend>Option group {groupIndex + 1}</legend>
      <label>Group name<input value={group.name} onChange={event => changeGroup(group.id, { name: event.target.value })} placeholder="e.g. Make it a meal" maxLength={80} /></label>
      <div className="editor-form-row">
        <label>Minimum choices<input type="number" min="0" step="1" value={group.minimum} onChange={event => changeGroup(group.id, { minimum: event.target.value })} /></label>
        <label>Maximum choices<input type="number" min="1" step="1" value={group.maximum} onChange={event => changeGroup(group.id, { maximum: event.target.value })} /></label>
      </div>
      {group.choices.map((choice, index) => <div className="choice-row" key={choice.id}>
        <label>Choice {index + 1}<input value={choice.name} onChange={event => changeGroup(group.id, { choices: group.choices.map(item => item.id === choice.id ? { ...item, name: event.target.value } : item) })} maxLength={80} /></label>
        <label>Extra (£)<input type="number" inputMode="decimal" step="0.01" min="0" value={choice.price} onChange={event => changeGroup(group.id, { choices: group.choices.map(item => item.id === choice.id ? { ...item, price: event.target.value } : item) })} /></label>
        <button type="button" className="icon-button" title={'Remove choice ' + (index + 1)} aria-label={'Remove choice ' + (index + 1)} onClick={() => changeGroup(group.id, { choices: group.choices.filter(item => item.id !== choice.id) })}><X size={17} /></button>
      </div>)}
      <div className="inline-actions">
        <button type="button" className="button secondary" onClick={() => changeGroup(group.id, { choices: [...group.choices, { id: newId(), name: '', price: '0.00' }] })}><Plus size={16} />Add choice</button>
        <button type="button" className="button quiet" onClick={() => setGroups(groups.filter(item => item.id !== group.id))}>Remove group</button>
      </div>
    </fieldset>)}
  </div>
}

function DishEditor({ editor, menu, onClose, onSave, onRemove }) {
  const [dish, setDish] = useState(() => editor.dish ?? blankDish())
  const [category, setCategory] = useState(editor.category)
  const [error, setError] = useState('')
  const set = (key, value) => setDish(current => ({ ...current, [key]: value }))
  const title = editor.dish ? 'Edit dish' : 'Add dish'
  return <Dialog title={title} className="drawer editor-drawer" onClose={onClose}>
    <div className="dialog-head"><h2>{title}</h2><CloseDialog label="Close dish editor" /></div>
    <form className="editor-form drawer-body" onSubmit={event => {
      event.preventDefault()
      const invalid = dishError(dish)
      setError(invalid)
      if (!invalid) onSave(category, { ...dish, name: dish.name.trim(), price: Number(dish.price).toFixed(2) })
    }}>
      <label>Dish name<input data-initial-focus required maxLength={90} value={dish.name} onChange={event => set('name', event.target.value)} /></label>
      <div className="editor-form-row">
        <label>Price (£)<input required type="number" min="0" step="0.01" inputMode="decimal" value={dish.price} onChange={event => set('price', event.target.value)} /></label>
        <label>Category<select value={category} onChange={event => setCategory(event.target.value)}>{menu.map(group => <option value={group.id} key={group.id}>{group.name}</option>)}</select></label>
      </div>
      <label>Description<textarea rows="2" maxLength={450} value={dish.description} onChange={event => set('description', event.target.value)} /></label>
      <label>Allergens<input maxLength={200} value={dish.allergens} onChange={event => set('allergens', event.target.value)} /></label>
      <label>Dish image URL<input type="url" value={dish.image ?? ''} onChange={event => set('image', event.target.value)} /></label>
      <label className="checkbox-field"><input type="checkbox" checked={dish.available} onChange={event => set('available', event.target.checked)} />Available on the menu</label>
      <OptionGroups groups={dish.groups} setGroups={value => set('groups', value)} />
      {error && <p role="alert" className="form-error">{error}</p>}
      <div className="editor-actions"><button className="button primary" type="submit">Save dish</button>
        {editor.dish && <button className="button secondary" type="button" onClick={onRemove}><Trash2 size={16} />Remove dish</button>}
      </div>
    </form>
  </Dialog>
}

function CategoryEditor({ category, menu, onSave, onClose, onRemove }) {
  const [name, setName] = useState(category?.name ?? '')
  const duplicate = menu.some(group => group.id !== category?.id && group.name.toLowerCase() === name.trim().toLowerCase())
  const title = category ? 'Edit category' : 'Add category'
  return <Dialog title={title} className="drawer editor-drawer" onClose={onClose}>
    <div className="dialog-head"><h2>{title}</h2><CloseDialog label="Close category editor" /></div>
    <form className="editor-form drawer-body" onSubmit={event => {
      event.preventDefault()
      if (name.trim() && !duplicate) onSave(name.trim())
    }}>
      <label>Category name<input data-initial-focus required maxLength={64} value={name} onChange={event => setName(event.target.value)} placeholder="e.g. Burgers" /></label>
      {duplicate && <p className="form-error" role="alert">A category with that name already exists.</p>}
      <div className="editor-actions"><button className="button primary" disabled={!name.trim() || duplicate}>Save category</button>
        {category && category.items.length === 0 && <button className="button secondary" type="button" onClick={onRemove}><Trash2 size={16} />Remove category</button>}
      </div>
    </form>
  </Dialog>
}

export default function MenuBuilder({ menu, setMenu }) {
  const [editor, setEditor] = useState(null)
  const [notice, setNotice] = useState(null)
  const [categoryId, setCategoryId] = useState(null)
  const activeCategory = menu.some(category => category.id === categoryId) ? categoryId : menu[0]?.id
  const sensors = useSensors(
    useSensor(MouseSensor, { activationConstraint: { distance: 5 } }),
    useSensor(TouchSensor, { activationConstraint: { delay: 180, tolerance: 6 } }),
    useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
  )
  const commit = (next, message, undo = false) => {
    setNotice({ message, previous: undo ? menu : null })
    setMenu(next)
  }
  const reorder = (list, from, to) => {
    const category = menu.find(group => group.id === list)
    const entries = list === 'categories' ? menu : category?.items
    if (!entries || from === to || from < 0 || to < 0 || from >= entries.length || to >= entries.length) return
    const moved = arrayMove(entries, from, to)
    const next = list === 'categories' ? moved : menu.map(group => group.id === list ? { ...group, items: moved } : group)
    commit(next, entries[from].name + ' moved to position ' + (to + 1) + '.', true)
  }
  const onDragEnd = ({ active, over }) => {
    const list = active.data.current?.list
    if (!over || active.id === over.id || !list || list !== over.data.current?.list) return
    const entries = list === 'categories' ? menu : menu.find(group => group.id === list)?.items ?? []
    reorder(list, entries.findIndex(entry => entry.id === active.id), entries.findIndex(entry => entry.id === over.id))
  }
  const category = menu.find(group => group.id === activeCategory)
  const dishCount = menu.reduce((total, group) => total + group.items.length, 0)
  return <>
    <Heading title="Menu Builder" subtitle={menu.length + (menu.length === 1 ? ' category' : ' categories') + ' · ' + dishCount + (dishCount === 1 ? ' dish' : ' dishes')}>
      <button className="button primary" onClick={() => setEditor({ type: 'category' })}><Plus size={17} />Add category</button>
    </Heading>
    <div className="editor-notice" role="status">{notice && <><CircleCheck size={15} />{notice.message}</>}{notice?.previous && <button className="text-button" onClick={() => {
      setMenu(notice.previous)
      setNotice({ message: 'Last change undone.' })
    }}>Undo</button>}</div>
    <DndContext sensors={sensors} collisionDetection={args => closestCenter({
      ...args, droppableContainers: args.droppableContainers.filter(target => target.data.current?.list === args.active.data.current?.list),
    })} onDragEnd={onDragEnd} accessibility={{ announcements: {
      onDragStart: ({ active }) => 'Picked up ' + active.data.current?.name + '.',
      onDragOver: ({ over }) => over ? 'Over ' + over.data.current?.name + '.' : 'Not over a valid position.',
      onDragEnd: ({ active }) => 'Released ' + active.data.current?.name + '.',
      onDragCancel: () => 'Reorder cancelled.',
    } }}>
      <div className="builder-layout">
        <section className="panel category-panel" aria-labelledby="categories-heading">
          <div className="panel-head"><h2 id="categories-heading">Categories</h2><ListPlus size={18} /></div>
          {menu.length ? <SortableContext items={menu.map(group => group.id)} strategy={verticalListSortingStrategy}>
            <ul className="category-list">
              {menu.map((group, index) => <SortableRow key={group.id} id={group.id} list="categories" name={group.name}>
                <button className="category-select" aria-pressed={group.id === activeCategory} onClick={() => setCategoryId(group.id)}><strong>{group.name}</strong><span>{group.items.length}</span></button>
                <MoveButtons name={group.name} index={index} count={menu.length} onMove={direction => reorder('categories', index, index + direction)} />
              </SortableRow>)}
            </ul>
          </SortableContext> : <p className="editor-empty">No categories yet.</p>}
        </section>
        <section className="panel dishes-panel" aria-labelledby="dishes-heading">
          <div className="panel-head">
            <div className="panel-title"><span className="metric-icon"><Utensils size={18} /></span><div><h2 id="dishes-heading">{category?.name ?? 'Dishes'}</h2><p>{category ? category.items.length + (category.items.length === 1 ? ' dish' : ' dishes') : 'Create a category to add dishes.'}</p></div></div>
            {category && <div className="button-group"><button className="icon-button" title="Edit category" aria-label="Edit category" onClick={() => setEditor({ type: 'category', category })}><Pencil size={17} /></button>
              <button className="button primary" onClick={() => setEditor({ type: 'dish', category: category.id })}><Plus size={17} />Add dish</button></div>}
          </div>
          {category?.items.length ? <SortableContext items={category.items.map(item => item.id)} strategy={verticalListSortingStrategy}>
            <ul className="dish-list">
              {category.items.map((item, index) => <SortableRow key={item.id} id={item.id} list={category.id} name={item.name}>
                <button className="dish-select" aria-label={'Edit ' + item.name} onClick={() => setEditor({ type: 'dish', category: category.id, dish: item })}><strong>{item.name}</strong>{item.description && <small>{item.description}</small>}</button>
                <strong className="dish-price">{money(Number(item.price))}</strong>
                <button className="dish-availability" title={'Mark ' + item.name + (item.available ? ' unavailable' : ' available')} aria-label={'Mark ' + item.name + (item.available ? ' unavailable' : ' available')}
                  onClick={() => commit(moveDish(menu, category.id, category.id, { ...item, available: !item.available }), item.name + (item.available ? ' is unavailable.' : ' is available.'), true)}>
                  <Pill tone={item.available ? 'mint' : 'amber'}>{item.available ? 'Available' : 'Unavailable'}</Pill>
                </button>
                <MoveButtons name={item.name} index={index} count={category.items.length} onMove={direction => reorder(category.id, index, index + direction)} />
              </SortableRow>)}
            </ul>
          </SortableContext> : category && <p className="editor-empty">No dishes in {category.name} yet.</p>}
        </section>
      </div>
    </DndContext>
    {editor?.type === 'category' && <CategoryEditor category={editor.category} menu={menu} onClose={() => setEditor(null)} onSave={name => {
      const id = editor.category?.id ?? newId()
      const next = editor.category ? menu.map(group => group.id === id ? { ...group, name } : group) : [...menu, { id, name, items: [] }]
      commit(next, editor.category ? 'Category saved.' : 'Category added.')
      setCategoryId(id)
      setEditor(null)
    }} onRemove={() => { commit(menu.filter(group => group.id !== editor.category.id), editor.category.name + ' removed.', true); setEditor(null) }} />}
    {editor?.type === 'dish' && <DishEditor editor={editor} menu={menu} onClose={() => setEditor(null)} onSave={(target, dish) => {
      commit(moveDish(menu, editor.dish ? editor.category : null, target, dish), editor.dish ? 'Dish saved.' : 'Dish added.')
      setCategoryId(target)
      setEditor(null)
    }} onRemove={() => {
      commit(menu.map(group => group.id === editor.category ? { ...group, items: group.items.filter(item => item.id !== editor.dish.id) } : group), editor.dish.name + ' removed.', true)
      setEditor(null)
    }} />}
  </>
}
