$(document).ready(function(){
    $('.hamburger').click(function(){
        $('.nav-links').toggleClass('show');
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');

    if(toggle){
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
    }
});
