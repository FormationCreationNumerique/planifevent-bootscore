

jQuery(document).ready(function($) {
    resetCalendar();
});

function resetCalendar(){
    jQuery("#calendar").empty();
    jQuery('#loaderCalendar').removeClass('invisible');
    jQuery.post(
        ajaxurl,
        {
            action  : 'getHTMLSecteurByCalendar',
            idEvent : ft_getURLIdEvent(),
            idPeriode : jQuery("#selectPeriodeCoupsFeu").val(),
        },
        function(output){
            jQuery('#loaderCalendar').addClass('invisible');
            jQuery("#calendar").append(output);
        }
    );
}

/*
	<div id='calendar-container'>
		<div id='calendar2'></div>
	</div>
*/
function resetfullCalendarPOC(){
document.addEventListener('DOMContentLoaded', function() {
    var date = new Date();
    var d = date.getDate();
    var m = date.getMonth();
    var y = date.getFullYear();
        /*
        Initialize fullCalendar and store into variable.
        Why in variable?
        Because doing so we can use it inside other function.
        In order to modify its option later.
    */
        
    var calendarEl = document.getElementById('calendar2');
    var calendar = new FullCalendar.Calendar(calendarEl,
    {
        /*
            header option will define our calendar header.
            left define what will be at left position in calendar
            center define what will be at center position in calendar
            right define what will be at right position in calendar
        */
        header:
        {
            left: '',//'prev,next today',
            //center: 'title',
            right: '',//'month,agendaWeek,agendaDay'
        },
        /*
            defaultView option used to define which view to show by default,
            for example we have used agendaWeek.
        */
        navLinks: false,
        defaultView: 'agendaWeek',
        lang: "fr",
        initialView: 'timeGridWeek',
        timeFormat: 'H:mm',
        height: '500px',
        businessHours: true,
        /*
            selectable:true will enable user to select datetime slot
            selectHelper will add helpers for selectable.
        */
        selectable: true,
        selectHelper: true,
        /*
            when user select timeslot this option code will execute.
            It has three arguments. Start,end and allDay.
            Start means starting time of event.
            End means ending time of event.
            allDay means if events is for entire day or not.
        */
        select: function(start, end, allDay)
        {
            /*
                after selection user will be promted for enter title for event.
            */
            var title = prompt('Event Title:');
            /*
                if title is enterd calendar will add title and event into fullCalendar.
            */
            if (title)
            {
                calendar.fullCalendar('renderEvent',
                    {
                        title: title,
                        start: start,
                        end: end,
                        allDay: allDay
                    },
                    true // make the event "stick"
                );
            }
            calendar.fullCalendar('unselect');
        },
        /*
            editable: true allow user to edit events.
        */
        editable: true,
        /*
            events is the main option for calendar.
            for demo we have added predefined events in json object.
        */
        eventClick: function(info) {
            var eventObj = info.event;
            if (eventObj.title) {
                alert('Event Name = ' + eventObj.title+' benevole = ' + eventObj.extendedProps.benevole);
                console.log('Event Name = ' + eventObj.title);
            }
        },

        events: [
            {
                title: 'All Day Event',
                start: new Date(y, m, 1),
                benevole : ['aaa', 'bbbb', 'ccc']
            },
            {
                title: 'Long Event',
                start: new Date(y, m, d-5),
                end: new Date(y, m, d-2),
                benevole : ['aaa', 'bbbb', 'ccc']
            },
            {
                id: 999,
                title: 'Repeating Event',
                start: new Date(y, m, d-3, 16, 0),
                allDay: false,
                benevole : ['aaa', 'bbbb', 'ccc']
            },
            {
                id: 999,
                title: 'Repeating Event',
                start: new Date(y, m, d+4, 16, 0),
                allDay: false,
                benevole : ['aaa', 'bbbb', 'ccc']
            },
            {
                title: 'Meeting',
                start: new Date(y, m, d, 10, 30),
                allDay: false,
                benevole : ['aaa', 'bbbb', 'ccc']
            },
            {
                title: 'Lunch',
                start: new Date(y, m, d, 12, 0),
                end: new Date(y, m, d, 14, 0),
                allDay: false
            },
            {
                title: '<div>ttt<b>sss</b></div>',
                start: new Date(y, m, d+1, 19, 0),
                end: new Date(y, m, d+1, 22, 30),
                allDay: false,
                benevole : ['aaa', 'bbbb', 'ccc']
            },
            {
                title: 'Birthday Party',
                start: new Date(y, m, d+1, 19, 0),
                end: new Date(y, m, d+1, 22, 30),
                allDay: false,
                benevole : ['aaa', 'bbbb', 'ccc']
            },
            {
                title: 'Click for Google',
                start: new Date(y, m, 28),
                end: new Date(y, m, 29),
                url: 'http://google.com/',
                benevole : ['aaa', 'bbbb', 'ccc']
            }
        ]
    });
    calendar.render();
});
}